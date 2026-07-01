<?php
require_once 'config/db.php';

function get_auth_header()
{
    if (isset($_SERVER['HTTP_AUTHORIZATION']))
        return $_SERVER['HTTP_AUTHORIZATION'];
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        return $headers['Authorization'] ?? null;
    }
    return null;
}

$auth = get_auth_header();
$token = "aa041b12-6551-401f-ba3b-281b7c1c048a";
if (!$auth || $auth !== "Bearer $token") {
    http_response_code(401);
    echo json_encode(["message" => "Unauthorized"]);
    exit;
}
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['transaction_id'])) {
    http_response_code(400);
    echo json_encode(["message" => "Invalid Data"]);
    exit;
}

$user_id = $data['user_id'];
$amount = $data['amount'];
$transaction_id = $data['transaction_id'];

try {
    $check = $conn->prepare("SELECT id FROM payments WHERE transaction_id = ?");
    $check->bind_param("s", $transaction_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo json_encode(["ok" => true, "message" => "Already processed"]);
        exit;
    }
    $conn->begin_transaction();
    $upd = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
    $upd->bind_param("di", $amount, $user_id);
    $upd->execute();
    $ins = $conn->prepare("INSERT INTO payments (user_id, amount, transaction_id, status, payment_system) VALUES (?, ?, ?, 'success', 'PayX')");
    $ins->bind_param("idss", $user_id, $amount, $transaction_id);
    $ins->execute();
    $conn->commit();
    http_response_code(200);
    echo json_encode(["ok" => true]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(["message" => "Database Error"]);
}