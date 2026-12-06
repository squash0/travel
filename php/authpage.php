<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();
if (empty($_POST['login']) || empty($_POST['password'])) {
    $_SESSION['message'] = "Заполните все поля!";
    header("Location: ../auth.php"); exit();
}
$login = trim($_POST['login']);
$password = $_POST['password'];
require_once '../database/db.php';
$stmt = $conn->prepare("SELECT * FROM users WHERE login=:l OR email=:e");
$stmt->execute([':l'=>$login, ':e'=>$login]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['message'] = "Неверный логин или пароль";
    header("Location: ../auth.php"); exit();
}
session_regenerate_id(true);
$_SESSION['user'] = [
    'userId' => $user['id'],
    'userLogin' => $user['login'],
    'userEmail' => $user['email'],
    'userTel' => $user['tel'],
    'userFio' => $user['fio'],
    'userRole' => $user['role'],
];
header("Location: ../index.php"); exit();