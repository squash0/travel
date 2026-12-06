<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();

foreach (['login','password','repPassword','email','tel','fio'] as $f) {
    if (empty($_POST[$f])) {
        $_SESSION['message'] = "Заполните все поля!";
        header("Location: ../register.php"); exit();
    }
}
if ($_POST['password'] !== $_POST['repPassword']) {
    $_SESSION['message'] = "Пароли не совпадают!";
    header("Location: ../register.php"); exit();
}
$login = trim($_POST['login']);
$password = trim($_POST['password']);
$email = trim($_POST['email']);
$tel = trim($_POST['tel']);
$fio = trim($_POST['fio']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['message'] = "Некорректный email";
    header("Location: ../register.php"); exit();
}
require_once '../database/db.php';

$check = $conn->prepare("SELECT EXISTS(SELECT 1 FROM users WHERE login=:l) AS l, 
                                EXISTS(SELECT 1 FROM users WHERE email=:e) AS e");
$check->execute([':l'=>$login, ':e'=>$email]);
$c = $check->fetch();
$errors = [];
if ($c['l']) $errors[] = 'Логин занят';
if ($c['e']) $errors[] = 'Email занят';
if ($errors) {
    $_SESSION['message'] = implode('. ', $errors) . '!';
    header("Location: ../register.php"); exit();
}
$ins = $conn->prepare("INSERT INTO users (login,password,email,tel,fio) VALUES (:l,:p,:e,:t,:f)");
$ins->execute([
    ':l'=>$login, ':p'=>password_hash($password, PASSWORD_DEFAULT),
    ':e'=>$email, ':t'=>$tel, ':f'=>$fio
]);
$_SESSION['message'] = "Успешная регистрация!";
header("Location: ../auth.php"); exit();