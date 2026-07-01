<?php
session_start();
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) {
    die("Kirish talab etiladi");
}
$user_id = $_SESSION['user_id'];
if (!isset($_GET['test_id'])) {
    die("Test tanlanmagan");
}
$test_id = (int)$_GET['test_id'];
$check_stmt = $conn->prepare("SELECT title FROM tests WHERE id = ? AND created_by = ?");
$check_stmt->bind_param("ii", $test_id, $user_id);
$check_stmt->execute();
$test_result = $check_stmt->get_result();
if ($test_result->num_rows === 0) {
    die("Xatolik: Bu test sizga tegishli emas yoki mavjud emas.");
}
$test_data = $test_result->fetch_assoc();
$test_title = $test_data['title'];

$sql = "SELECT u.name, r.score, r.total_questions, r.created_at 
        FROM results r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.test_id = ? 
        ORDER BY r.score DESC, r.created_at ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $test_id);
$stmt->execute();
$results = $stmt->get_result();

$filename = preg_replace('/[^a-zA-Z0-9]/', '_', $test_title) . "_" . date('Y-m-d') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<table border="1">
    <thead>
        <tr style="background-color: #4CAF50; color: white;">
            <th colspan="5" style="font-size: 16px; padding: 10px;">
                Test: <?php echo htmlspecialchars($test_title); ?>
            </th>
        </tr>
        <tr style="background-color: #f2f2f2;">
            <th style="width: 50px;">#</th>
            <th style="width: 250px;">F.I.O (O'quvchi)</th>
            <th style="width: 150px;">To'g'ri Javoblar</th>
            <th style="width: 100px;">Foiz (%)</th>
            <th style="width: 150px;">Topshirilgan vaqt</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $i = 1;
        while ($row = $results->fetch_assoc()): 
            $percentage = ($row['total_questions'] > 0) ? round(($row['score'] / $row['total_questions']) * 100) : 0;
            $color = ($percentage < 70) ? '#ffcccc' : '#ffffff';
        ?>
        <tr style="background-color: <?php echo $color; ?>">
            <td style="text-align: center;"><?php echo $i++; ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td style="text-align: center;">
                <?php echo $row['score']; ?> / <?php echo $row['total_questions']; ?>
            </td>
            <td style="text-align: center; font-weight: bold;">
                <?php echo $percentage; ?>%
            </td>
            <td style="text-align: center;">
                <?php echo date('d.m.Y H:i', strtotime($row['created_at'])); ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>