<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();
if (!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit(); }
require_once '../database/db.php';

$itemId = (int)$_POST['item_id'];
$dir    = $_POST['direction'] ?? 'up';

$check = $conn->prepare("SELECT ti.* FROM trip_items ti 
                          JOIN trips t ON ti.trip_id = t.id 
                          WHERE ti.id=:id AND t.user_id=:uid");
$check->execute([':id'=>$itemId, ':uid'=>$_SESSION['user']['userId']]);
$item = $check->fetch();
if (!$item) { header('Location: ../index.php'); exit(); }

if ($dir === 'up') {
    $q = $conn->prepare("SELECT * FROM trip_items 
                          WHERE trip_id=:tid AND day_date=:d AND sort_order < :so 
                          ORDER BY sort_order DESC LIMIT 1");
} else {
    $q = $conn->prepare("SELECT * FROM trip_items 
                          WHERE trip_id=:tid AND day_date=:d AND sort_order > :so 
                          ORDER BY sort_order ASC LIMIT 1");
}
$q->execute([':tid'=>$item['trip_id'], ':d'=>$item['day_date'], ':so'=>$item['sort_order']]);
$other = $q->fetch();

if ($other) {
    $a = $conn->prepare("UPDATE trip_items SET sort_order=:so WHERE id=:id");
    $a->execute([':so'=>$other['sort_order'], ':id'=>$item['id']]);
    $a->execute([':so'=>$item['sort_order'], ':id'=>$other['id']]);
}
header("Location: ../trip.php?id={$item['trip_id']}");
exit();