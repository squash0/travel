<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(); }
session_start();
if (!isset($_SESSION['user'])) { header('Location: ../auth.php'); exit(); }
$id = (int)($_POST['id'] ?? 0);
require_once '../database/db.php';
$del = $conn->prepare("DELETE FROM trips WHERE id=:id AND user_id=:uid");
$del->execute([':id'=>$id, ':uid'=>$_SESSION['user']['userId']]);
$_SESSION['message'] = 'Поездка удалена';
header('Location: ../index.php');
exit();