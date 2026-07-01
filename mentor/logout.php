<?php
// logout.php

session_start();

// Barcha session ma'lumotlarini o'chirish
$_SESSION = [];

// Sessionni yo'q qilish
session_destroy();

// Cookie ham o'chiriladi (xavfsizlik uchun)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Login sahifaga qaytarish
header("Location: index.php");
exit;
?>