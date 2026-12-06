<?php
session_start();
require_once 'database/db.php';

if (!isset($_SESSION['user'])) {
    $isLogged = false;
} else {
    $isLogged = true;
    $userId = $_SESSION['user']['userId'];

    $search = trim($_GET['q'] ?? '');
    $filter = $_GET['filter'] ?? 'all'; // upcoming / past / all
    $today  = date('Y-m-d');

    $sql = "SELECT t.*, 
            (SELECT COALESCE(SUM(cost),0) FROM trip_items WHERE trip_id = t.id) AS total_cost,
            (SELECT COUNT(*) FROM trip_items WHERE trip_id = t.id) AS items_count
            FROM trips t WHERE t.user_id = :uid";
    $params = [':uid' => $userId];

    if ($search !== '') {
        $sql .= " AND t.title LIKE :q";
        $params[':q'] = '%' . $search . '%';
    }
    if ($filter === 'upcoming') {
        $sql .= " AND t.start_date >= :today";
        $params[':today'] = $today;
    } elseif ($filter === 'past') {
        $sql .= " AND t.end_date < :today2";
        $params[':today2'] = $today;
    }
    $sql .= " ORDER BY t.start_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $trips = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Планировщик путешествий</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <header class="site-header">
        <a href="index.php" class="logo">Планировщик путешествий</a>
        <nav>
            <a href="index.php">Главная</a>
            <?php if ($isLogged): ?>
                <a href="tripForm.php">Новая поездка</a>
                <a href="php/logOut.php">Выйти (<?= htmlspecialchars($_SESSION['user']['userLogin']) ?>)</a>
            <?php else: ?>
                <a href="auth.php">Войти</a>
                <a href="register.php">Регистрация</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <?php if (!$isLogged): ?>
            <section class="hero">
                <div class="hero-text">
                    <h1>Планируйте поездки удобно</h1>
                    <p>Маршрут по дням, контроль бюджета, список вещей — всё в одном месте.</p>
                    <a href="register.php" class="btn">Начать бесплатно</a>
                    <a href="auth.php" class="btn ghost">Войти</a>
                </div>
            </section>
            <section class="features">
                <div class="feature-card"><h3>Маршрут по дням</h3><p>Добавляйте места и активности на каждый день</p></div>
                <div class="feature-card"><h3>Бюджет под контролем</h3><p>Видите остаток или превышение в реальном времени</p></div>
                <div class="feature-card"><h3>Список вещей</h3><p>Отмечайте собранное и ничего не забудьте</p></div>
            </section>
        <?php else: ?>
            <?php if (isset($_SESSION['message'])): ?>
                <p class="msg"><?= $_SESSION['message'] ?></p>
                <?php unset($_SESSION['message']); endif; ?>

            <h1>Мои поездки</h1>

            <form method="GET" class="search-bar">
                <input type="text" name="q" placeholder="Поиск по названию" value="<?= htmlspecialchars($search) ?>">
                <select name="filter">
                    <option value="all"      <?= $filter==='all'?'selected':'' ?>>Все</option>
                    <option value="upcoming" <?= $filter==='upcoming'?'selected':'' ?>>Предстоящие</option>
                    <option value="past"     <?= $filter==='past'?'selected':'' ?>>Прошедшие</option>
                </select>
                <button type="submit" class="btn small">Применить</button>
                <a href="tripForm.php" class="btn small">+ Новая поездка</a>
            </form>

            <?php if (count($trips) === 0): ?>
                <p>Поездок не найдено. <a href="tripForm.php">Создать первую</a>.</p>
            <?php else: ?>
                <div class="trip-grid">
                    <?php foreach ($trips as $t): 
                        $remain = $t['budget'] - $t['total_cost'];
                        $status = '';
                        if ($t['end_date'] < $today) $status = 'past';
                        elseif ($t['start_date'] > $today) $status = 'upcoming';
                        else $status = 'active';
                    ?>
                        <div class="trip-card trip-<?= $status ?>">
                            <div class="trip-dates">
                                <?= date('d.m.Y', strtotime($t['start_date'])) ?> — 
                                <?= date('d.m.Y', strtotime($t['end_date'])) ?>
                            </div>
                            <h3><a href="trip.php?id=<?= $t['id'] ?>"><?= htmlspecialchars($t['title']) ?></a></h3>
                            <p class="dest"><?= htmlspecialchars($t['destination']) ?></p>
                            <p class="cost-line">
                                Бюджет: <strong><?= number_format($t['budget'], 0, ',', ' ') ?> ₽</strong><br>
                                Потрачено: <strong><?= number_format($t['total_cost'], 0, ',', ' ') ?> ₽</strong><br>
                                <?php if ($remain >= 0): ?>
                                    Остаток: <span class="ok"><?= number_format($remain, 0, ',', ' ') ?> ₽</span>
                                <?php else: ?>
                                    Превышение: <span class="over"><?= number_format(-$remain, 0, ',', ' ') ?> ₽</span>
                                <?php endif; ?>
                            </p>
                            <p class="muted">Пунктов: <?= $t['items_count'] ?></p>
                            <div class="trip-actions">
                                <a href="trip.php?id=<?= $t['id'] ?>" class="btn small">Открыть</a>
                                <a href="tripForm.php?id=<?= $t['id'] ?>" class="btn small ghost">Изменить</a>
                                <form action="php/deleteTrip.php" method="POST" class="inline" 
                                      onsubmit="return confirm('Удалить поездку «<?= htmlspecialchars($t['title']) ?>»?');">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn small danger">Удалить</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <footer class="site-footer">
        <p>© <?= date('Y') ?> Планировщик путешествий</p>
    </footer>
</body>
</html>