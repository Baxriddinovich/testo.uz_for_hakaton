<?php
/**
 * TO'G'RIDAN-TO'G'RI BALANSNI YANGILASH (MYSQLI VERSION)
 */
require_once 'db_mysqli.php'; // Yuqoridagi mysqli fayli

// Kelgan JSON ni olish
$raw_data = file_get_contents('php://input');
$data = json_decode($raw_data, true);

if (!$data) {
    die("JSON ma'lumot kelmadi");
}

$user_id = intval($data['user_id'] ?? 0);
$amount  = floatval($data['amount'] ?? 0);
$type    = $data['type'] ?? ''; 
$transaction_id = $data['transaction_id'] ?? 'TR_'.time();
$source  = $data['source'] ?? 'System';

if ($type === 'in' && $user_id > 0 && $amount > 0) {

    // 1. BALANSNI YANGILASH (ENG ASOSIY QISM)
    $sql_update = "UPDATE users SET balance = balance + $amount WHERE id = $user_id";
    
    if ($conn->query($sql_update) === TRUE) {
        if ($conn->affected_rows > 0) {
            $msg = "Balans muvaffaqiyatli yangilandi. ";
        } else {
            $msg = "Foydalanuvchi topilmadi (ID: $user_id). ";
        }
    } else {
        $msg = "Balansni yangilashda xato: " . $conn->error;
    }

    // 2. PAYMENTS JADVALIGA YOZISH
    $sql_pay = "INSERT INTO payments (user_id, amount, transaction_id, status, payment_system) 
                VALUES ($user_id, $amount, '$transaction_id', 'success', '$source')";
    $conn->query($sql_pay);

    // 3. TRANSACTIONS JADVALIGA YOZISH
    $sql_trans = "INSERT INTO transactions (user_id, amount, type, description, status, payment_method, transaction_id) 
                  VALUES ($user_id, $amount, 'deposit', 'Hamyon to\'ldirildi', 'paid', '$source', '$transaction_id')";
    $conn->query($sql_trans);

    // Natijani qaytarish
    echo json_encode(['status' => 'ok', 'message' => $msg]);

} else {
    echo json_encode(['status' => 'error', 'message' => 'Shartlar bajarilmadi']);
}
?>