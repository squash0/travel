<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();
if (!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit(); }
require_once '../database/db.php';

$userId = $_SESSION['user']['userId'];
$id     = (int)$_POST['id'];
$tripId = (int)$_POST['trip_id'];
$title  = trim($_POST['title'] ?? '');
$time   = $_POST['time'] ?: null;
$address = trim($_POST['address'] ?? '');
$cost   = (float)($_POST['cost'] ?? 0);

$check = $conn->prepare("SELECT ti.id FROM trip_items ti 
                          JOIN trips t ON ti.trip_id = t.id 
                          WHERE ti.id=:id AND t.user_id=:uid");
$check->execute([':id'=>$id, ':uid'=>$userId]);
if (!$check->fetch()) { header('Location: ../index.php'); exit(); }

$upd = $conn->prepare("UPDATE trip_items SET title=:t, time=:tm, address=:a, cost=:c WHERE id=:id");
$upd->execute([':t'=>$title, ':tm'=>$time, ':a'=>$address, ':c'=>$cost, ':id'=>$id]);
$_SESSION['message'] = 'Пункт обновлён';
header("Location: ../trip.php?id=$tripId");
exit();