<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit();
}
require_once 'database/db.php';

$userId = $_SESSION['user']['userId'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare("SELECT * FROM trips WHERE id = :id AND user_id = :uid");
$stmt->execute([':id' => $id, ':uid' => $userId]);
$trip = $stmt->fetch();

if (!$trip) {
    $_SESSION['message'] = 'Поездка не найдена';
    header('Location: index.php');
    exit();
}

$stmt = $conn->prepare("SELECT * FROM trip_items 
                        WHERE trip_id = :tid 
                        ORDER BY day_date ASC, sort_order ASC, time ASC, id ASC");
$stmt->execute([':tid' => $id]);
$allItems = $stmt->fetchAll();

$byDay = [];
foreach ($allItems as $it) {
    $byDay[$it['day_date']][] = $it;
}

$stmt = $conn->prepare("SELECT * FROM packing_items WHERE trip_id = :tid ORDER BY is_packed ASC, id ASC");
$stmt->execute([':tid' => $id]);
$packing = $stmt->fetchAll();
$packedCount = 0;
foreach ($packing as $p) if ($p['is_packed']) $packedCount++;

$days = [];
$cur = strtotime($trip['start_date']);
$end = strtotime($trip['end_date']);
while ($cur <= $end) {
    $days[] = date('Y-m-d', $cur);
    $cur = strtotime('+1 day', $cur);
}

$totalCost = 0;
$dayCost = [];
foreach ($byDay as $d => $items) {
    $s = 0;
    foreach ($items as $i) $s += (float)$i['cost'];
    $dayCost[$d] = $s;
    $totalCost += $s;
}
$remaining = $trip['budget'] - $totalCost;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($trip['title']) ?> — Планировщик</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <header class="site-header">
        <a href="index.php" class="logo">Планировщик путешествий</a>
        <nav>
            <a href="index.php">Главная</a>
            <a href="php/logOut.php">Выйти</a>
        </nav>
    </header>
    <main>
        <?php if (isset($_SESSION['message'])): ?>
            <p class="msg"><?= $_SESSION['message'] ?></p>
            <?php unset($_SESSION['message']); endif; ?>

        <div class="trip-header">
            <div>
                <h1><?= htmlspecialchars($trip['title']) ?></h1>
                <p class="dest"><strong>Куда:</strong> <?= htmlspecialchars($trip['destination']) ?></p>
                <p><strong>Даты:</strong> <?= date('d.m.Y', strtotime($trip['start_date'])) ?> — <?= date('d.m.Y', strtotime($trip['end_date'])) ?></p>
            </div>
            <div class="trip-actions">
                <a href="tripForm.php?id=<?= $trip['id'] ?>" class="btn small ghost">Изменить</a>
                <form action="php/deleteTrip.php" method="POST" class="inline" 
                      onsubmit="return confirm('Удалить поездку «<?= htmlspecialchars($trip['title']) ?>»?');">
                    <input type="hidden" name="id" value="<?= $trip['id'] ?>">
                    <button type="submit" class="btn small danger">Удалить</button>
                </form>
            </div>
        </div>

        <div class="budget-box <?= $remaining < 0 ? 'over' : 'ok' ?>">
            <div><span class="label">Бюджет</span><strong><?= number_format($trip['budget'], 0, ',', ' ') ?> ₽</strong></div>
            <div><span class="label">Потрачено</span><strong><?= number_format($totalCost, 0, ',', ' ') ?> ₽</strong></div>
            <?php if ($remaining >= 0): ?>
                <div class="remain"><span class="label">Остаток</span><strong><?= number_format($remaining, 0, ',', ' ') ?> ₽</strong></div>
            <?php else: ?>
                <div class="over-amount"><span class="label">Превышение на</span><strong><?= number_format(-$remaining, 0, ',', ' ') ?> ₽</strong></div>
            <?php endif; ?>
        </div>

        <h2>Маршрут по дням</h2>
        <?php foreach ($days as $day):
            $items = $byDay[$day] ?? [];
            $daySum = $dayCost[$day] ?? 0;
        ?>
            <section class="day-section">
                <div class="day-header">
                    <h3><?= date('d.m.Y (D)', strtotime($day)) ?></h3>
                    <span class="day-sum">Расходы за день: <strong><?= number_format($daySum, 0, ',', ' ') ?> ₽</strong></span>
                </div>

                <?php if (count($items) === 0): ?>
                    <p class="muted">Пока пусто. Добавьте первое место ниже.</p>
                <?php else: ?>
                    <ul class="route-list">
                        <?php foreach ($items as $i): ?>
                            <li class="route-item">
                                <div class="route-main">
                                    <span class="route-time"><?= $i['time'] ? date('H:i', strtotime($i['time'])) : '—' ?></span>
                                    <div class="route-text">
                                        <strong><?= htmlspecialchars($i['title']) ?></strong>
                                        <?php if ($i['address']): ?>
                                            <div class="muted"><?= htmlspecialchars($i['address']) ?></div>
                                        <?php endif; ?>
                                        <div class="cost"><?= number_format($i['cost'], 0, ',', ' ') ?> ₽</div>
                                    </div>
                                    <div class="route-controls">
                                        <form action="php/moveItem.php" method="POST" class="inline">
                                            <input type="hidden" name="item_id" value="<?= $i['id'] ?>">
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" class="btn tiny">↑</button>
                                        </form>
                                        <form action="php/moveItem.php" method="POST" class="inline">
                                            <input type="hidden" name="item_id" value="<?= $i['id'] ?>">
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" class="btn tiny">↓</button>
                                        </form>
                                        <a href="php/editItem.php?id=<?= $i['id'] ?>" class="btn tiny ghost" hidden></a>
                                        <button type="button" class="btn tiny ghost" 
                                            onclick="openItemEdit(<?= $i['id'] ?>, '<?= htmlspecialchars(addslashes($i['title'])) ?>', '<?= $i['time'] ?>', '<?= htmlspecialchars(addslashes($i['address'])) ?>', '<?= $i['cost'] ?>', '<?= $day ?>')">✎</button>
                                        <form action="php/deleteItem.php" method="POST" class="inline" 
                                              onsubmit="return confirm('Удалить пункт «<?= htmlspecialchars($i['title']) ?>»?');">
                                            <input type="hidden" name="id" value="<?= $i['id'] ?>">
                                            <button type="submit" class="btn tiny danger">×</button>
                                        </form>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form action="php/saveItem.php" method="POST" class="add-item-form">
                    <input type="hidden" name="trip_id" value="<?= $trip['id'] ?>">
                    <input type="hidden" name="day_date" value="<?= $day ?>">
                    <input type="text" required name="title" placeholder="Название места">
                    <input type="time" name="time">
                    <input type="text" name="address" placeholder="Адрес или примечание">
                    <input type="number" step="0.01" min="0" name="cost" placeholder="Стоимость, ₽" value="0">
                    <button type="submit" class="btn small">Добавить</button>
                </form>
            </section>
        <?php endforeach; ?>

        <h2>Список вещей</h2>
        <p class="muted">Собрано: <strong><?= $packedCount ?></strong> из <strong><?= count($packing) ?></strong> (осталось: <?= count($packing) - $packedCount ?>)</p>

        <form action="php/savePacking.php" method="POST" class="add-item-form">
            <input type="hidden" name="trip_id" value="<?= $trip['id'] ?>">
            <input type="text" required name="name" placeholder="Что взять (например, паспорт)">
            <button type="submit" class="btn small">Добавить вещь</button>
        </form>

        <?php if (count($packing) > 0): ?>
            <ul class="packing-list">
                <?php foreach ($packing as $p): ?>
                    <li class="<?= $p['is_packed'] ? 'packed' : '' ?>">
                        <form action="php/togglePacking.php" method="POST" class="inline">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn tiny <?= $p['is_packed'] ? '' : 'ghost' ?>">
                                <?= $p['is_packed'] ? '✓' : '○' ?>
                            </button>
                        </form>
                        <span><?= htmlspecialchars($p['name']) ?></span>
                        <form action="php/deletePacking.php" method="POST" class="inline" style="margin-left:auto;"
                              onsubmit="return confirm('Удалить вещь?');">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn tiny danger">×</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>

    <div id="edit-modal" class="modal" style="display:none;">
        <div class="modal-box">
            <h3>Редактирование пункта</h3>
            <form action="php/updateItem.php" method="POST">
                <input type="hidden" name="id" id="edit-id">
                <input type="hidden" name="trip_id" value="<?= $trip['id'] ?>">
                <label>Название<input type="text" name="title" id="edit-title" required></label>
                <label>Время<input type="time" name="time" id="edit-time"></label>
                <label>Адрес / примечание<input type="text" name="address" id="edit-address"></label>
                <label>Стоимость<input type="number" step="0.01" min="0" name="cost" id="edit-cost"></label>
                <div class="modal-actions">
                    <button type="submit" class="btn">Сохранить</button>
                    <button type="button" class="btn ghost" onclick="closeItemEdit()">Отмена</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openItemEdit(id, title, time, address, cost) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-title').value = title;
            document.getElementById('edit-time').value = time || '';
            document.getElementById('edit-address').value = address || '';
            document.getElementById('edit-cost').value = cost || 0;
            document.getElementById('edit-modal').style.display = 'flex';
        }
        function closeItemEdit() {
            document.getElementById('edit-modal').style.display = 'none';
        }
    </script>

    <footer class="site-footer"><p>© <?= date('Y') ?> Планировщик путешествий</p></footer>
</body>
</html>