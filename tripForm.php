<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit();
}
require_once 'database/db.php';

$userId = $_SESSION['user']['userId'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = false;
$trip = [
    'title' => '', 'destination' => '', 'start_date' => '',
    'end_date' => '', 'budget' => ''
];

if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM trips WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $id, ':uid' => $userId]);
    $found = $stmt->fetch();
    if (!$found) {
        $_SESSION['message'] = 'Поездка не найдена';
        header('Location: index.php');
        exit();
    }
    $trip = $found;
    $edit = true;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $edit ? 'Редактирование поездки' : 'Новая поездка' ?></title>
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
        <h1><?= $edit ? 'Редактирование поездки' : 'Новая поездка' ?></h1>
        <?php if (isset($_SESSION['message'])): ?>
            <p class="msg msg-error"><?= $_SESSION['message'] ?></p>
            <?php unset($_SESSION['message']); endif; ?>
        <form action="php/saveTrip.php" method="POST">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= $trip['id'] ?>">
            <?php endif; ?>
            <label for="title">Название</label>
            <input type="text" required name="title" id="title" value="<?= htmlspecialchars($trip['title']) ?>" placeholder="Например: Лето в Сочи">
            <label for="destination">Пункт назначения</label>
            <input type="text" required name="destination" id="destination" value="<?= htmlspecialchars($trip['destination']) ?>" placeholder="Город, страна">
            <label for="start_date">Дата начала</label>
            <input type="date" required name="start_date" id="start_date" value="<?= htmlspecialchars($trip['start_date']) ?>">
            <label for="end_date">Дата окончания</label>
            <input type="date" required name="end_date" id="end_date" value="<?= htmlspecialchars($trip['end_date']) ?>">
            <label for="budget">Планируемый бюджет, ₽</label>
            <input type="number" step="0.01" min="0" required name="budget" id="budget" value="<?= htmlspecialchars($trip['budget']) ?>" placeholder="10000">
            <input type="submit" value="<?= $edit ? 'Сохранить' : 'Создать поездку' ?>">
            <a href="index.php" class="btn ghost">Отмена</a>
        </form>
    </main>
    <footer class="site-footer"><p>© <?= date('Y') ?> Планировщик путешествий</p></footer>
</body>
</html>