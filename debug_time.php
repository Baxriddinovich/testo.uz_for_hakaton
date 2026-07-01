<?php
include 'config/db.php'; // mysqli ulanishi bor fayl
session_start();

echo "<h2>Vaqtni Tekshirish Paneli</h2>";

// 1. PHP Vaqti
echo "<b>1. PHP (Toshkent):</b> " . date('Y-m-d H:i:s') . " (Timestamp: " . time() . ")<br>";

// 2. MySQL Vaqti
$res = $conn->query("SELECT NOW() as db_now, @@session.time_zone as tz");
$row = $res->fetch_assoc();
echo "<b>2. MySQL Vaqti:</b> " . $row['db_now'] . " (Timezone: " . $row['tz'] . ")<br>";

// 3. Test ma'lumotlarini tekshirish
if (isset($_SESSION['current_test_code'])) {
    $code = $_SESSION['current_test_code'];
    $stmt = $conn->prepare("SELECT id, title, duration, start_time, end_time FROM tests WHERE test_code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $test = $stmt->get_result()->fetch_assoc();

    if ($test) {
        echo "<h3>Test ma'lumotlari (Kod: $code):</h3>";
        echo "Nomi: " . $test['title'] . "<br>";
        echo "Davomiyligi: " . $test['duration'] . " minut<br>";
        echo "Boshlanish vaqti (DB): " . ($test['start_time'] ?: 'Belgilanmagan') . "<br>";
        echo "Tugash vaqti (DB): " . ($test['end_time'] ?: 'Belgilanmagan') . "<br>";

        $current_time = time();
        $end_ts = strtotime($test['end_time']);
        $diff = $end_ts - $current_time;

        echo "<h4>Hisob-kitob:</h4>";
        echo "Hozirgi vaqt (TS): $current_time<br>";
        echo "Tugash vaqti (TS): $end_ts<br>";
        echo "Farq (Soniyada): $diff<br>";

        if ($diff <= 0 && !empty($test['end_time'])) {
            echo "<b style='color:red'>Xato: Kod end_time o'tib ketgan deb hisoblayapti!</b>";
        } else {
            echo "<b style='color:green'>Vaqt hali bor.</b>";
        }
    } else {
        echo "<b style='color:red'>Sessiyadagi test kodi bazadan topilmadi!</b>";
    }
} else {
    echo "<b>Sessiyada test kodi yo'q. Avval dashboarddan kodni kiriting.</b>";
}
?>