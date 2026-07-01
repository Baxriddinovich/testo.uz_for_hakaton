<?php
header('Content-Type: application/json');
session_start();
require_once 'config/db.php';
 $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
 $response = ['success' => false, 'message' => 'Ma\'lumot topilmadi'];

if ($id > 0) {
    $sql = "SELECT * FROM news WHERE id = $id";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $news = $result->fetch_assoc();
        $created_at = strtotime($news['created_at']);
        $news['date'] = date('d.m.Y', $created_at);
        $news['time'] = date('H:i', $created_at);   

        $response = [
            'success' => true,
            'news' => $news
        ];
    } else {
        $response['message'] = 'Yangilik bazadan topilmadi';
    }
} else {
    $response['message'] = 'Noto\'g\'ri so\'rov yuborildi';
}

echo json_encode($response);
exit;
?>