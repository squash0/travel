<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();
if (!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit(); }

$userId      = $_SESSION['user']['userId'];
$id          = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$title       = trim($_POST['title'] ?? '');
$destination = trim($_POST['destination'] ?? '');
$startDate   = $_POST['start_date'] ?? '';
$endDate     = $_POST['end_date'] ?? '';
$budget      = (float)($_POST['budget'] ?? 0);

require_once '../database/db.php';

$errors = [];
if ($title === '' || $destination === '' || !$startDate || !$endDate) {
    $errors[] = 'Заполните все обязательные поля';
}
if ($budget < 0) $errors[] = 'Бюджет не может быть отрицательным';
if ($startDate && $endDate && strtotime($endDate) < strtotime($startDate)) {
    $errors[] = 'Дата окончания не может быть раньше даты начала';
}
if ($errors) {
    $_SESSION['message'] = implode('. ', $errors);
    header('Location: ../tripForm.php' . ($id ? "?id=$id" : ''));
    exit();
}

if ($id > 0) {
    $upd = $conn->prepare("UPDATE trips SET title=:t, destination=:d, start_date=:s, 
                            end_date=:e, budget=:b WHERE id=:id AND user_id=:uid");
    $upd->execute([
        ':t'=>$title, ':d'=>$destination, ':s'=>$startDate, ':e'=>$endDate,
        ':b'=>$budget, ':id'=>$id, ':uid'=>$userId
    ]);
    $_SESSION['message'] = 'Поездка обновлена';
    header("Location: ../trip.php?id=$id");
} else {
    $ins = $conn->prepare("INSERT INTO trips (user_id, title, destination, start_date, end_date, budget) 
                            VALUES (:uid, :t, :d, :s, :e, :b)");
    $ins->execute([
        ':uid'=>$userId, ':t'=>$title, ':d'=>$destination,
        ':s'=>$startDate, ':e'=>$endDate, ':b'=>$budget
    ]);
    $newId = $conn->lastInsertId();
    $_SESSION['message'] = 'Поездка создана';
    header("Location: ../trip.php?id=$newId");
}
exit();