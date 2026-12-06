<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <header class="site-header">
        <a href="index.php" class="logo">Планировщик путешествий</a>
        <nav><a href="index.php">Главная</a><a href="register.php">Регистрация</a></nav>
    </header>
    <main>
        <h1>Вход</h1>
        <?php if (isset($_SESSION['message'])): ?>
            <p class="msg"><?= $_SESSION['message'] ?></p>
            <?php unset($_SESSION['message']); endif; ?>
        <form action="php/authpage.php" method="POST">
            <label for="login">Логин или email</label>
            <input type="text" required name="login" id="login" placeholder="Введите логин или email">
            <label for="password">Пароль</label>
            <input type="password" required name="password" id="password" placeholder="Введите пароль">
            <input type="submit" value="Войти">
            <p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
        </form>
    </main>
    <footer class="site-footer"><p>© <?= date('Y') ?> Планировщик путешествий</p></footer>
</body>
</html>