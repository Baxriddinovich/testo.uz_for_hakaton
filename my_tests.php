<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$tests = [];
$sql = "SELECT t.*, 
        (SELECT COUNT(*) FROM results r WHERE r.test_id = t.id) as students_count
        FROM tests t 
        WHERE t.created_by = ? 
        ORDER BY t.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <title>Testlar Bazasi | EDU.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; font-family: sans-serif; }
        .glass-card { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .btn-excel { background: #217346; color: white; border: none; } 
        .btn-excel:hover { background: #1a5c38; color: white; }
    </style>
</head>
<body class="p-4">

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>📚 Mening Testlarim Bazasi</h2>
        <a href="teacher_dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Ortga</a>
    </div>

    <div class="glass-card">
        <?php if (empty($tests)): ?>
            <div class="text-center py-5">
                <p class="text-muted">Siz hali test yaratmagansiz.</p>
                <a href="add_test.php" class="btn btn-primary">Yangi test yaratish</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#ID</th>
                            <th>Test Nomi</th>
                            <th>Savollar</th>
                            <th>Qatnashganlar</th>
                            <th>Yaratilgan sana</th>
                            <th class="text-end">Natijalarni Yuklash</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($tests as $test): ?>
                        <tr>
                            <td><?php echo $test['id']; ?></td>
                            <td class="fw-bold text-primary"><?php echo htmlspecialchars($test['title']); ?></td>
                            <td><?php echo $test['questions_count']; ?> ta</td>
                            <td>
                                <span class="badge bg-info text-dark">
                                    <?php echo $test['students_count']; ?> o'quvchi
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($test['created_at'])); ?></td>
                            <td class="text-end">
                                <?php if($test['students_count'] > 0): ?>
                                    <a href="export_results.php?test_id=<?php echo $test['id']; ?>" class="btn btn-sm btn-excel" title="Excel formatda yuklash">
                                        <i class="fas fa-file-excel me-1"></i> Yuklash
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-secondary" disabled title="Hali hech kim yechmagan">
                                        <i class="fas fa-ban"></i> Bo'sh
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>