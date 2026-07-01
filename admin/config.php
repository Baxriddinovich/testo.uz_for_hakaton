<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$db   = 'mockexam_db';
$user = 'mockuser';        
$pass = 'Boburbek@2005';            

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Bazaga ulanishda xatolik yuz berdi."); 
}

if (!function_exists('is_admin')) {
    function is_admin() {
        return isset($_SESSION['user_id']) && 
               isset($_SESSION['role']) && 
               $_SESSION['role'] === 'admin';
    }
}

if (!function_exists('redirect_if_not_admin')) {
    function redirect_if_not_admin() {
        if (!is_admin()) {
            header("Location: login.php");
            exit();
        }
    }
}
?>