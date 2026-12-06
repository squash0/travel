<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <script defer src="js/script.js"></script>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <header class="site-header">
        <a href="index.php" class="logo">Планировщик путешествий</a>
        <nav><a href="index.php">Главная</a><a href="auth.php">Войти</a></nav>
    </header>
    <main>
        <h1>Регистрация</h1>
        <?php if (isset($_SESSION['message'])): ?>
            <p class="msg"><?= $_SESSION['message'] ?></p>
            <?php unset($_SESSION['message']); endif; ?>
        <form action="php/reg.php" method="POST">
            <label for="login">Логин</label>
            <input type="text" required name="login" id="login" placeholder="Введите логин">
            <label for="password">Пароль</label>
            <input type="password" class="password" required name="password" id="password" placeholder="Введите пароль">
            <label for="repPassword">Повторите пароль</label>
            <input type="password" class="password" required name="repPassword" id="repPassword" placeholder="Введите пароль">
            <p id="message"></p>
            <label for="email">Email</label>
            <input type="email" required name="email" id="email" placeholder="Введите email">
            <label for="tel">Телефон</label>
            <input type="tel" required name="tel" id="tel" placeholder="Введите телефон">
            <label for="fio">ФИО</label>
            <input type="text" required name="fio" id="fio" placeholder="Введите ФИО">
            <label for="accept">Согласен с правилами</label>
            <input type="checkbox" required name="accept" id="accept">
            <input type="submit" id="submit" value="Зарегистрироваться">
            <p>Есть аккаунт? <a href="auth.php">Войти</a></p>
        </form>
    </main>
    <footer class="site-footer"><p>© <?= date('Y') ?> Планировщик путешествий</p></footer>
</body>
</html>