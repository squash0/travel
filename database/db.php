<?php
$host = "mysql:host=sql111.infinityfree.com;dbname=if0_43630659_travel;charset=utf8";
$user = "if0_43630659";
$pass = "keeMzBru6vM9xm"; 
$errMode = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
try {
    $conn = new PDO($host, $user, $pass, $errMode);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}