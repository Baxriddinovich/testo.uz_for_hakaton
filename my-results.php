<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$results = [];
$stats = [
    'total_tests' => 0,
    'average_score' => 0,
    'best_score' => 0
];

try {
    $sql = "SELECT r.*, t.title 
            FROM results r 
            JOIN tests t ON r.test_id = t.id 
            WHERE r.user_id = ? 
            ORDER BY r.created_at DESC";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("<div class='alert alert-danger m-3'>SQL Xatoligi: " . $conn->error . "</div>");
    }

    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        $result_set = $stmt->get_result();
        $total_percentage = 0;

        while ($row = $result_set->fetch_assoc()) {
            $percentage = ($row['total_questions'] > 0)
                ? round(($row['score'] / $row['total_questions']) * 100)
                : 0;

            $row['percentage'] = $percentage;
            $results[] = $row;
            $total_percentage += $percentage;
            if ($percentage > $stats['best_score']) {
                $stats['best_score'] = $percentage;
            }
        }

        $stats['total_tests'] = count($results);
        if ($stats['total_tests'] > 0) {
            $stats['average_score'] = round($total_percentage / $stats['total_tests']);
        }
    } else {
        throw new Exception("Execute xatosi: " . $stmt->error);
    }

} catch (Exception $e) {
    die("<div class='alert alert-danger m-3'>Tizim xatoligi: " . $e->getMessage() . "</div>");
}
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Natijalarim | EDU.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary: #7209b7;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --dark: #111827;
            --light: #f8f9fa;
            --radius: 12px;
            --radius-lg: 20px;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(180deg, var(--dark) 0%, #1f2937 100%);
            z-index: 1000;
            padding: 1.5rem;
            color: white;
            transition: var(--transition);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 2rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.875rem 1rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: var(--radius);
            margin-bottom: 0.5rem;
            transition: var(--transition);
        }

        .nav-link:hover,
        .nav-link.active {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            transition: var(--transition);
        }

        /* Glass Cards */
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        /* Stats Cards */
        .stat-card {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            color: white;
        }

        /* Result Item */
        .result-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.5rem;
            background: white;
            border-radius: var(--radius);
            margin-bottom: 1rem;
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .result-item:hover {
            border-color: var(--primary);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.1);
        }

        .result-info h5 {
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }

        .result-meta {
            color: #6c757d;
            font-size: 0.875rem;
            display: flex;
            gap: 15px;
        }

        .result-meta i {
            margin-right: 5px;
            color: var(--primary);
        }

        /* Circular Progress */
        .progress-circle {
            position: relative;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: conic-gradient(var(--primary) 0%, #e9ecef 0%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .progress-circle::before {
            content: '';
            position: absolute;
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 50%;
        }

        .progress-value {
            position: relative;
            font-weight: 700;
            font-size: 0.9rem;
        }

        /* Status Badges */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .status-pass {
            background: rgba(6, 214, 160, 0.1);
            color: var(--success);
        }

        .status-fail {
            background: rgba(239, 71, 111, 0.1);
            color: var(--danger);
        }

        /* Mobile Toggle */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1100;
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 900;
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1.5rem;
                padding-top: 80px;
            }

            .menu-toggle {
                display: block;
            }

            .sidebar-overlay.active {
                display: block;
            }

            .stat-card {
                padding: 1rem;
            }

            .result-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .result-actions {
                width: 100%;
                display: flex;
                justify-content: space-between;
                align-items: center;
                width: 100%;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
    </style>
</head>

<body>

    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    <div class="sidebar-overlay" onclick="toggleSidebar()" id="overlay"></div>

    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <i class="fas fa-graduation-cap"></i>
            <span>EDU.UZ</span>
        </div>
        <div class="nav-section">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="tests.php" class="nav-link">
                <i class="fas fa-book-open"></i> Testlar
            </a>
            <a href="my-results.php" class="nav-link active">
                <i class="fas fa-chart-line"></i> Natijalarim
            </a>
            <a href="wallet.php" class="nav-link">
                <i class="fas fa-wallet"></i> Hamyon
            </a>
            <a href="settings.php" class="nav-link">
                <i class="fas fa-cog"></i> Sozlamalar
            </a>
        </div>
    </nav>

    <main class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold m-0">Mening Natijalarim</h2>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="glass-card stat-card fade-in" style="animation-delay: 0.1s">
                    <div class="stat-icon bg-primary shadow-sm">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?php echo $stats['total_tests']; ?></h3>
                        <p class="text-muted m-0">Jami testlar</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-card stat-card fade-in" style="animation-delay: 0.2s">
                    <div class="stat-icon bg-warning shadow-sm text-white">
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?php echo $stats['average_score']; ?>%</h3>
                        <p class="text-muted m-0">O'rtacha natija</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-card stat-card fade-in" style="animation-delay: 0.3s">
                    <div class="stat-icon bg-success shadow-sm">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0"><?php echo $stats['best_score']; ?>%</h3>
                        <p class="text-muted m-0">Eng yaxshi natija</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Natijalar Ro'yxati -->
        <div class="glass-card p-4 fade-in" style="animation-delay: 0.4s">
            <h5 class="fw-bold mb-4">Barcha urinishlar tarixi</h5>

            <?php if (empty($results)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Hozircha natijalar yo'q</h5>
                    <p class="text-muted">Birinchi testingizni yechib ko'ring!</p>
                    <a href="tests.php" class="btn btn-primary rounded-pill px-4 mt-2">Testga o'tish</a>
                </div>
            <?php else: ?>
                <div class="results-list">
                    <?php foreach ($results as $index => $res):
                        $percent = $res['percentage'];
                        $is_pass = $percent >= 70;
                        $color = $is_pass ? '#06d6a0' : '#ef476f';
                        $bg_gradient = "conic-gradient($color {$percent}%, #e9ecef {$percent}%)";
                        $status_text = $is_pass ? "Muvaffaqiyatli" : "Yiqildi";
                        $status_class = $is_pass ? "status-pass" : "status-fail";
                        $delay = 0.1 * ($index + 1);
                        ?>
                        <div class="result-item fade-in" style="animation-delay: <?php echo $delay; ?>s">
                            <div class="d-flex align-items-center gap-3">
                                <div class="progress-circle" style="background: <?php echo $bg_gradient; ?>">
                                    <span class="progress-value"
                                        style="color: <?php echo $color; ?>"><?php echo $percent; ?>%</span>
                                </div>
                                <div class="result-info">
                                    <h5><?php echo htmlspecialchars($res['title']); ?></h5>
                                    <div class="result-meta">
                                        <span><i class="far fa-calendar-alt"></i>
                                            <?php echo date('d.m.Y H:i', strtotime($res['created_at'])); ?></span>
                                        <span><i class="far fa-check-circle"></i> <?php echo $res['score']; ?> /
                                            <?php echo $res['total_questions']; ?> to'g'ri</span>
                                    </div>
                                </div>
                            </div>

                            <div class="result-actions">
                                <span class="status-badge <?php echo $status_class; ?> me-3">
                                    <?php echo $status_text; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }
    </script>

</body>

</html>