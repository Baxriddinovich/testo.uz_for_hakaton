<?php
// index.php

// 1. Sessiyani boshlash
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Bazaga ulanish
// Diqqat: config.php joyini to'g'ri ko'rsating. 
// Agar index.php 'mentor' papkasida bo'lsa, 'config.php' deb yozing.
// Agar boshqa papkada bo'lsa, yo'lni shu yerdan tuzating.
require_once '../admin/config.php';

// Agar allaqachon kirgan bo'lsa
if (isset($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
    exit;
}

 $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($login) && !empty($password)) {
        
        // Bazadan foydalanuvchini olish (SQL Injection himoyasi bilan)
        $stmt = $pdo->prepare("SELECT * FROM users WHERE login = :login LIMIT 1");
        $stmt->execute(['login' => $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Tekshirish:
        // 1. Foydalanuvchi bazada bormi?
        // 2. Parol to'g'rimi? (Bazada shifrlanmagan deb hisoblaymiz)
        // 3. Login aynan 'Rayow_40770' mi? (Faqat shu kishi kira olishi kerak!)
        if ($user && $password === $user['password'] && $user['login'] === 'Rayow_40770') {
            
            // Xavfsizlik: Sessiya ID ni yangilash
            session_regenerate_id(true);

            // === MUHIM O'ZGARISH ===
            // Dashboard.php kutayotgan barcha o'zgaruvchilarni to'ldiramiz:
            
            $_SESSION['admin_logged_in'] = true;       // Dashboard kirish huquqi
            $_SESSION['user_login'] = $user['login'];  // Dashboard login tekshiruvi uchun
            $_SESSION['admin_name'] = $user['name'];   // Headerda ismi chiqishi uchun
            
            // Qo'shimcha ma'lumotlar
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];

            // Dashboardga yo'naltirish
            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Login yoki Parol noto'g'ri yoki ruxsat yo'q!";
        }

    } else {
        $error = "Iltimos, barcha maydonlarni to'ldiring!";
    }
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <title>Tizimga kirish</title>
    <style>
        body { font-family: sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 350px; }
        h2 { text-align: center; margin-bottom: 20px; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #218838; }
        .error { color: red; text-align: center; margin-bottom: 15px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Mentor Paneliga Kirish</h2>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="login" placeholder="Login" required autocomplete="off">
            <input type="password" name="password" placeholder="Parol" required>
            <button type="submit">Kirish</button>
        </form>
    </div>
</body>
</html>