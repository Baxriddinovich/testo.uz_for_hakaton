<?php
$servername = "localhost";
$username = "mockuser";
$password = "Boburbek@2005";
$dbname = "mockexam_db";
//$servername = "localhost";
//$username = "root";
//$password = "";
//$dbname = "mockexam_db";


$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    error_log("DB Connection failed: " . $conn->connect_error);
    die("Server bilan ulanishda xatolik yuz berdi.");
}
$conn->query("SET time_zone = '+05:00'");

date_default_timezone_set('Asia/Tashkent');
$conn->set_charset("utf8mb4");
?>
