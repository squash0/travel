<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();
if (!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit(); }
require_once '../database/db.php';
$id = (int)$_POST['id'];
$check = $conn->prepare("SELECT pi.trip_id, pi.is_packed FROM packing_items pi 
                          JOIN trips t ON pi.trip_id = t.id 
                          WHERE pi.id=:id AND t.user_id=:uid");
$check->execute([':id'=>$id, ':uid'=>$_SESSION['user']['userId']]);
$row = $check->fetch();
if (!$row) { header('Location: ../index.php'); exit(); }
$conn->prepare("UPDATE packing_items SET is_packed = 1 - is_packed WHERE id=:id")
     ->execute([':id'=>$id]);
header("Location: ../trip.php?id={$row['trip_id']}");
exit();