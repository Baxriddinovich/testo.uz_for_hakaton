<?php
$host = 'localhost';
$user = 'mockuser';
$pass = 'Boburbek@2005';
$db   = 'mockexam_db';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Ulanish xatosi: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>