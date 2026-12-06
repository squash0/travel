<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();
if (!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit(); }
require_once '../database/db.php';

$userId  = $_SESSION['user']['userId'];
$tripId  = (int)$_POST['trip_id'];
$dayDate = $_POST['day_date'] ?? '';
$title   = trim($_POST['title'] ?? '');
$time    = $_POST['time'] ?: null;
$address = trim($_POST['address'] ?? '');
$cost    = (float)($_POST['cost'] ?? 0);

$check = $conn->prepare("SELECT * FROM trips WHERE id=:id AND user_id=:uid");
$check->execute([':id'=>$tripId, ':uid'=>$userId]);
$trip = $check->fetch();
if (!$trip) { header('Location: ../index.php'); exit(); }

if ($title === '' || $dayDate === '') {
    $_SESSION['message'] = 'Заполните название пункта';
    header("Location: ../trip.php?id=$tripId"); exit();
}
if ($dayDate < $trip['start_date'] || $dayDate > $trip['end_date']) {
    $_SESSION['message'] = 'Дата пункта вне диапазона поездки';
    header("Location: ../trip.php?id=$tripId"); exit();
}
if ($cost < 0) $cost = 0;

$maxStmt = $conn->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 AS next FROM trip_items 
                            WHERE trip_id=:tid AND day_date=:d");
$maxStmt->execute([':tid'=>$tripId, ':d'=>$dayDate]);
$next = $maxStmt->fetch()['next'];

$ins = $conn->prepare("INSERT INTO trip_items (trip_id, day_date, title, time, address, cost, sort_order) 
                        VALUES (:tid, :d, :t, :tm, :a, :c, :so)");
$ins->execute([
    ':tid'=>$tripId, ':d'=>$dayDate, ':t'=>$title, ':tm'=>$time,
    ':a'=>$address, ':c'=>$cost, ':so'=>$next
]);
$_SESSION['message'] = 'Пункт добавлен';
header("Location: ../trip.php?id=$tripId");
exit();