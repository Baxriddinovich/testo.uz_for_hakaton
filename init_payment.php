<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $amount = intval($_POST['amount']);
    
    $token = "aa041b12-6551-401f-ba3b-281b7c1c048a";
    $api_url = "https://backend.payx.uz/api/v1/invoice";

    if ($amount < 1000) die("Minimal summa 1000 so'm");

    $data = [
        "amount" => $amount,
        "description" => "Hamyonni to'ldirish. ID: $user_id",
        "payer_reference" => (string)$user_id 
    ];
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        "Content-Type: application/json",
        "Accept: application/json",
        "Accept-Language: uz"
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        die("PayX aloqa xatosi: " . $error);
    }

    $result = json_decode($response, true);

    if (isset($result['pay_url'])) {
        header("Location: " . $result['pay_url']);
        exit();
    } else {
        die("Xatolik: " . ($result['message'] ?? "PayX dan javob olinmadi"));
    }
}