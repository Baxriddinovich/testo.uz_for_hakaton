<?php
// get_stats.php
require_once '../config.php'; // Bu yerda $pdo bor

header('Content-Type: application/json');

try {
    // 1. Bugungi jami tushum
    // fetchColumn() bitta qiymatni (SUM) olish uchun eng qulayi
    $today = date('Y-m-d');
    $stmt1 = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE status='success' AND DATE(created_at) = ?");
    $stmt1->execute([$today]);
    $today_total = $stmt1->fetchColumn() ?? 0;

    // 2. Jami muvaffaqiyatli to'lovlar soni
    $stmt2 = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='success'");
    $success_count = $stmt2->fetchColumn() ?? 0;

    // 3. Jami foydalanuvchilar soni
    $stmt3 = $pdo->query("SELECT COUNT(*) FROM users");
    $total_users = $stmt3->fetchColumn() ?? 0;

    // 4. Oxirgi 10 ta to'lov (User nomi bilan birga)
    // users jadvalida 'name' ustuni borligini tekshiring (agar yo'q bo'lsa 'username' yoki 'full_name' qiling)
    $sql = "SELECT p.*, u.full_name as name 
            FROM payments p 
            LEFT JOIN users u ON p.user_id = u.id 
            ORDER BY p.created_at DESC 
            LIMIT 10";
    $stmt4 = $pdo->query($sql);
    $recent_payments = $stmt4->fetchAll(PDO::FETCH_ASSOC);

    // Barcha ma'lumotlarni JSON formatida chiqarish
    echo json_encode([
        'today_total' => (float)$today_total,
        'success_count' => (int)$success_count,
        'total_users' => (int)$total_users,
        'recent_payments' => $recent_payments
    ]);

} catch (PDOException $e) {
    // Xatolik bo'lsa JSON formatida qaytarish
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage(),
        'today_total' => 0,
        'success_count' => 0,
        'total_users' => 0,
        'recent_payments' => []
    ]);
}