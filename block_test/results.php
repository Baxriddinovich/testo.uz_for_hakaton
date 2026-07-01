<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Tashkent');

session_start();
require_once '../admin/config.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }

 $user_id = $_SESSION['user_id'];
 $test_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

 $test_query = $pdo->prepare("
    SELECT t.*, f1.nomi as fan1_nomi, f2.nomi as fan2_nomi 
    FROM testlar t
    JOIN fanlar f1 ON t.birinchi_fan_id = f1.id
    JOIN fanlar f2 ON t.ikkinchi_fan_id = f2.id
    WHERE t.id = ? AND t.foydalanuvchi_id = ? AND t.holat = 'tugagan'
");
 $test_query->execute([$test_id, $user_id]);
 $test = $test_query->fetch(PDO::FETCH_ASSOC);

if (!$test) {
    die("<h2>Natija topilmadi!</h2><p>Test hali yakunlanmagan yoki ID noto'g'ri. <a href='index.php'>Orqaga qaytish</a></p>");
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <title>Natija #<?= $test_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; padding: 50px 0; }
        .res-card { background: #fff; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); padding: 30px; }
        .score { font-size: 64px; font-weight: bold; color: #007bff; margin: 20px 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="res-card text-center">
                <h1>Test Natijasi</h1>
                <div class="score"><?= number_format($test['umumiy_ball'], 1) ?> <small style="font-size: 24px;">ball</small></div>
                <p class="text-muted mb-4"><?= $test['fan1_nomi'] ?> + <?= $test['fan2_nomi'] ?></p>
                <a href="../dashboard/" class="btn btn-primary px-5 py-2">Asosiy sahifaga qaytish</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>