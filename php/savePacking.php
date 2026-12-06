<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();
if (!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit(); }
require_once '../database/db.php';

$tripId = (int)$_POST['trip_id'];
$name   = trim($_POST['name'] ?? '');
$check  = $conn->prepare("SELECT id FROM trips WHERE id=:id AND user_id=:uid");
$check->execute([':id'=>$tripId, ':uid'=>$_SESSION['user']['userId']]);
if (!$check->fetch()) { header('Location: ../index.php'); exit(); }
if ($name === '') {
    $_SESSION['message'] = 'Введите название вещи';
    header("Location: ../trip.php?id=$tripId"); exit();
}
$conn->prepare("INSERT INTO packing_items (trip_id, name) VALUES (:tid, :n)")
     ->execute([':tid'=>$tripId, ':n'=>$name]);
$_SESSION['message'] = 'Вещь добавлена';
header("Location: ../trip.php?id=$tripId");
exit();