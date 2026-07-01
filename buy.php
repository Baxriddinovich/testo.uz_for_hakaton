<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$test_id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT price, title FROM tests WHERE id = ?");
$stmt->bind_param("i", $test_id);
$stmt->execute();
$test = $stmt->get_result()->fetch_assoc();

if (!$test) {
    die("Test topilmadi.");
}
$stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$check = $conn->prepare("SELECT id FROM user_purchases WHERE user_id = ? AND test_id = ?");
$check->bind_param("ii", $user_id, $test_id);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    header("Location: start_test.php?id=$test_id");
    exit();
}

if ($user['balance'] >= $test['price']) {
    $conn->begin_transaction();
    try {
        $new_balance = $user['balance'] - $test['price'];
        $update = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
        $update->bind_param("di", $new_balance, $user_id);
        $update->execute();

        $insert = $conn->prepare("INSERT INTO user_purchases (user_id, test_id) VALUES (?, ?)");
        $insert->bind_param("ii", $user_id, $test_id);
        $insert->execute();

        $conn->commit();

        header("Location: start_test.php?id=$test_id&purchased=success");
    } catch (Exception $e) {
        $conn->rollback();
        echo "Xatolik yuz berdi.";
    }
} else {
    header("Location: wallet.php?error=insufficient_funds");
}
?>