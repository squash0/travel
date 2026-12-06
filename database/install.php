<?php
require_once 'db.php';

$login = 'admin';
$pass  = 'admin123';

$check = $conn->prepare("SELECT id FROM users WHERE login = :login");
$check->execute([':login' => $login]);

if ($check->fetch()) {
    echo "Администратор уже существует. Можно удалить install.php";
    exit();
}

$hash = password_hash($pass, PASSWORD_DEFAULT);
$ins = $conn->prepare("INSERT INTO users (login, password, email, tel, fio, role) 
                       VALUES (:l, :p, :e, :t, :f, 'admin')");
$ins->execute([
    ':l' => $login,
    ':p' => $hash,
    ':e' => 'admin@travel.local',
    ':t' => '+7 (900) 000-00-00',
    ':f' => 'Администратор',
]);

echo "Админ создан!<br>Логин: admin<br>Пароль: admin123<br><br>";
echo "Удалите файл database/install.php и перейдите <a href='../auth.php'>на страницу входа</a>";