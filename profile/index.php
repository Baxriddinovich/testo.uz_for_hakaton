<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/db.php'; // Bazaga ulanish fayli

// 1. Auth tekshiruvi
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

 $user_id = (int) $_SESSION['user_id'];

// 2. Foydalanuvchi ma'lumotlari
 $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
 $stmt->bind_param("i", $user_id);
 $stmt->execute();
 $user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Xatolik: Foydalanuvchi topilmadi!");
}

// 3. Faol sessiya (Testni davom ettirish)
 $stmt_active = $conn->prepare("SELECT a.*, t.title FROM active_sessions a JOIN tests t ON a.test_id = t.id WHERE a.user_id = ? LIMIT 1");
 $stmt_active->bind_param("i", $user_id);
 $stmt_active->execute();
 $active_session = $stmt_active->get_result()->fetch_assoc();

// 4. Umumiy statistika
 $stmt_stats = $conn->prepare("SELECT COUNT(*) as total_tests, AVG((score/total_questions)*100) as avg_score, MAX(score) as max_score FROM results WHERE user_id = ?");
 $stmt_stats->bind_param("i", $user_id);
 $stmt_stats->execute();
 $stats = $stmt_stats->get_result()->fetch_assoc();

 $total_tests = $stats['total_tests'] ?? 0;
 $avg_score = round($stats['avg_score'] ?? 0, 1);
 $max_score = $stats['max_score'] ?? 0;

// 5. Reyting (Global)
 $stmt_rank = $conn->prepare("SELECT COUNT(*) + 1 as `position` FROM users WHERE global_score > ?");
 $stmt_rank->bind_param("d", $user['global_score']);
 $stmt_rank->execute();
 $rank_result = $stmt_rank->get_result()->fetch_assoc();
 $rank = $rank_result['position'];

// 6. Fanlar bo'yicha statistika
 $stmt_subjects = $conn->prepare("
    SELECT s.name, AVG((r.score/r.total_questions)*100) as avg_p 
    FROM results r 
    JOIN tests t ON r.test_id = t.id 
    JOIN subjects s ON t.subject_id = s.id 
    WHERE r.user_id = ? 
    GROUP BY s.id LIMIT 5
");
 $stmt_subjects->bind_param("i", $user_id);
 $stmt_subjects->execute();
 $subject_stats = $stmt_subjects->get_result()->fetch_all(MYSQLI_ASSOC);

// 7. Grafik uchun oxirgi 10 ta natija
 $stmt_chart = $conn->prepare("SELECT (score/total_questions*100) as p, DATE_FORMAT(created_at, '%d %b') as d FROM results WHERE user_id = ? ORDER BY created_at ASC LIMIT 10");
 $stmt_chart->bind_param("i", $user_id);
 $stmt_chart->execute();
 $chart_raw = $stmt_chart->get_result()->fetch_all(MYSQLI_ASSOC);

 $c_labels = json_encode(array_column($chart_raw, 'd'));
 $c_data = json_encode(array_column($chart_raw, 'p'));

// 8. Batafsil tarix (Jadval uchun)
 $stmt_history = $conn->prepare("
    SELECT r.score, r.total_questions, r.created_at, t.title 
    FROM results r 
    JOIN tests t ON r.test_id = t.id 
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
 $stmt_history->bind_param("i", $user_id);
 $stmt_history->execute();
 $history_list = $stmt_history->get_result()->fetch_all(MYSQLI_ASSOC);

// XP hisoblash
 $xp_percent = ($user['global_score'] > 0) ? ($user['global_score'] % 1000) / 10 : 0;

// Badgalar logikasi
 $badges = [];
if ($total_tests >= 1) $badges[] = ['icon' => 'fa-seedling', 'color' => 'text-success', 'title' => 'Boshlang\'ich', 'desc' => 'Birinchi testni yechdi'];
if ($total_tests >= 10) $badges[] = ['icon' => 'fa-fire', 'color' => 'text-danger', 'title' => 'Faol', 'desc' => '10 ta test yechdi'];
if ($avg_score >= 90) $badges[] = ['icon' => 'fa-crown', 'color' => 'text-warning', 'title' => 'Zukko', 'desc' => 'O\'rtacha 90%+ ball'];
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil | Testo.uz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary: #7209b7;
            --success: #4cc9f0;
            --dark: #111827;
            --light: #f8f9fa;
            --radius: 12px;
            --radius-lg: 20px;
            --transition: all 0.3s ease;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ========== SIDEBAR STYLES (YANGILANGAN) ========== */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(180deg, rgba(17, 24, 39, 0.98) 0%, rgba(31, 41, 55, 0.98) 100%);
            backdrop-filter: blur(12px);
            z-index: 1050;
            padding: 1.5rem;
            color: white;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar.active { transform: translateX(0); }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .brand i {
            background: linear-gradient(135deg, var(--primary) 0%, var(--success) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 1.8rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 0.9rem 1.25rem;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 0.5rem;
            transition: var(--transition);
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.08);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: white;
            border-radius: 0 4px 4px 0;
        }

        .nav-link.text-danger {
            color: #f87171 !important;
        }
        .nav-link.text-danger:hover {
            background: rgba(248, 113, 113, 0.1);
        }

        /* --- Main Content --- */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            transition: margin-left 0.3s ease, background 0.3s;
        }

        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1100;
            background: white;
            color: var(--dark);
            border: none;
            width: 45px; height: 45px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            cursor: pointer;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1040;
            opacity: 0;
            transition: opacity 0.3s;
            backdrop-filter: blur(2px);
        }
        
        .sidebar-overlay.active { display: block; opacity: 1; }

        /* --- Cards & Components --- */
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            height: 100%;
            transition: var(--transition);
        }
        
        .glass-card:hover { transform: translateY(-2px); box-shadow: 0 15px 35px rgba(0,0,0,0.08); }

        .avatar-xl {
            width: 100px; height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .level-badge {
            position: absolute;
            bottom: 0; right: 0;
            background: var(--primary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
            border: 2px solid white;
        }

        .stat-icon {
            width: 50px; height: 50px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.25rem;
        }

        .progress { height: 8px; border-radius: 10px; background: #e9ecef; }
        .progress-bar { border-radius: 10px; }

        .chart-container { position: relative; height: 300px; width: 100%; }

        /* Dark Mode Overrides */
        body.dark-mode {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #e2e8f0;
        }
        body.dark-mode .glass-card {
            background: rgba(30, 41, 59, 0.8);
            border-color: rgba(255,255,255,0.1);
            color: #fff;
        }
        body.dark-mode .text-muted { color: #94a3b8 !important; }
        body.dark-mode .table { color: #fff; border-color: #334155; }
        body.dark-mode .table-light { background-color: #1e293b; color: #fff; }
        body.dark-mode .form-select { background-color: #334155; border-color: #475569; color: #fff; }
        body.dark-mode .menu-toggle { background: #334155; color: #fff; }

        /* --- Responsive --- */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 4rem;
            }
            .menu-toggle { display: flex; align-items: center; justify-content: center; }
        }

        @media (max-width: 576px) {
            .stats-grid-cols > div {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>

    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- SIDEBAR NAVBAR -->
    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <i class="fas fa-graduation-cap"></i>
            <span>Testo.uz</span>
        </div>

        <div class="nav flex-column">
            <a href="../dashboard" class="nav-link"><i class="fas fa-home"></i> Bosh sahifa</a>
            <a href="../block_test" class="nav-link"><i class="fas fa-file-alt"></i> Blok test</a>
            <a href="../tests" class="nav-link"><i class="fas fa-file-alt"></i> Testlar</a>
            <a href="#" class="nav-link active"><i class="fas fa-user"></i> Profil</a>
            <a href="../wallet" class="nav-link"><i class="fas fa-wallet"></i> Hamyon</a>
            <a href="../settings" class="nav-link"><i class="fas fa-cog"></i> Sozlamalar</a>
            <a href="../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <h4 class="fw-bold mb-1">Profil</h4>
                <p class="text-muted mb-0 small">Shaxsiy ma'lumotlaringiz va statistikangiz</p>
            </div>
            <button class="btn btn-outline-secondary rounded-pill px-3" onclick="toggleDarkMode()">
                <i class="fas fa-moon me-2"></i> Rejim
            </button>
        </div>

        <!-- Active Session Alert -->
        <?php if ($active_session): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center rounded-4 border-0 shadow-sm p-3 mb-4" style="background: linear-gradient(90deg, #f6d365 0%, #fda085 100%); color: #333;">
            <span class="fw-bold"><i class="fas fa-clock fa-spin me-2"></i> Davom etmagan test: <?= htmlspecialchars($active_session['title']) ?></span>
            <a href="../solve_test.php?id=<?= $active_session['test_id'] ?>" class="btn btn-dark btn-sm rounded-pill px-4">Davom ettirish</a>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Profile Card -->
            <div class="col-lg-4 col-md-12">
                <div class="glass-card text-center">
                    <div class="position-relative d-inline-block mb-3">
                        <img src="../uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" 
                             onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['name']) ?>&background=4361ee&color=fff'" 
                             class="avatar-xl" alt="Avatar">
                        <div class="level-badge">Lvl <?= htmlspecialchars($user['level']) ?></div>
                    </div>
                    <h4 class="fw-bold"><?= htmlspecialchars($user['name']) ?></h4>
                    <p class="text-muted mb-4 small"><?= htmlspecialchars($user['role']) ?> • ID: <?= $user['id'] ?></p>
                    
                    <div class="p-3 rounded-3 text-start mb-3" style="background-color: rgba(67, 97, 238, 0.05);">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>XP (Tajriba)</span>
                            <span class="fw-bold text-primary"><?= number_format($user['global_score']) ?></span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar bg-primary" style="width: <?= $xp_percent ?>%"></div>
                        </div>
                        <small class="text-muted mt-1 d-block">Keyingi darajagacha <?= 1000 - ($user['global_score'] % 1000) ?> XP</small>
                    </div>
                    
                    <a href="#" class="btn btn-outline-primary w-100 rounded-pill">Profilni tahrirlash</a>
                </div>

                <!-- Badges -->
                <?php if(!empty($badges)): ?>
                <div class="glass-card mt-4">
                    <h6 class="fw-bold mb-3">Yutuqlar</h6>
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <?php foreach($badges as $badge): ?>
                        <div class="text-center p-2" style="min-width: 70px;">
                            <div class="stat-icon bg-light mx-auto mb-1 <?= $badge['color'] ?>">
                                <i class="fas <?= $badge['icon'] ?>"></i>
                            </div>
                            <small class="d-block fw-bold" style="font-size: 0.65rem"><?= $badge['title'] ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Main Stats -->
            <div class="col-lg-8 col-md-12">
                <div class="row g-3 mb-4 stats-grid-cols">
                    <div class="col-6 col-md-3">
                        <div class="glass-card d-flex flex-column justify-content-center text-center">
                            <small class="text-muted text-uppercase ls-1 small">Testlar</small>
                            <h2 class="fw-bold mb-0"><?= $total_tests ?></h2>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="glass-card d-flex flex-column justify-content-center text-center">
                            <small class="text-muted text-uppercase ls-1 small">O'rtacha</small>
                            <h2 class="fw-bold mb-0 text-success"><?= $avg_score ?>%</h2>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="glass-card d-flex flex-column justify-content-center text-center">
                            <small class="text-muted text-uppercase ls-1 small">Reyting</small>
                            <h2 class="fw-bold mb-0 text-warning">#<?= $rank ?></h2>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="glass-card d-flex flex-column justify-content-center text-center text-white" style="background: linear-gradient(135deg, #4361ee, #4cc9f0);">
                            <small class="text-white-50 text-uppercase ls-1 small">Hamyon</small>
                            <h2 class="fw-bold mb-0" style="font-size: 1.2rem"><?= number_format($user['balance']) ?> <span style="font-size: 0.8rem">so'm</span></h2>
                        </div>
                    </div>
                </div>

                <!-- Chart & Subjects -->
                <div class="row g-4">
                    <div class="col-md-8">
                        <div class="glass-card h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold m-0">Progress tarixi</h6>
                                <select class="form-select form-select-sm w-auto border-0 bg-light shadow-none">
                                    <option>Oxirgi 10 ta</option>
                                </select>
                            </div>
                            <div class="chart-container">
                                <canvas id="userChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="glass-card h-100">
                            <h6 class="fw-bold mb-3">Fanlar</h6>
                            <?php if (empty($subject_stats)): ?>
                                <p class="text-center text-muted small py-4 mb-0">Ma'lumot yo'q</p>
                            <?php else: ?>
                                <?php foreach($subject_stats as $sub): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="fw-bold"><?= htmlspecialchars($sub['name']) ?></span>
                                        <span><?= round($sub['avg_p'], 0) ?>%</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-primary" style="width: <?= $sub['avg_p'] ?>%"></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- History Table -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="glass-card">
                    <h6 class="fw-bold mb-3">Oxirgi natijalar</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Test nomi</th>
                                    <th>Sana</th>
                                    <th>To'g'ri javoblar</th>
                                    <th>Foiz</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($history_list)): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-muted">Hali test yechilmagan</td></tr>
                                <?php else: ?>
                                    <?php foreach($history_list as $h): 
                                        $percent = ($h['score'] / $h['total_questions']) * 100;
                                        $statusClass = $percent >= 70 ? 'bg-success' : 'bg-danger';
                                        $statusText = $percent >= 70 ? 'Topshirildi' : 'Topshirilmadi';
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($h['title']) ?></td>
                                        <td class="text-muted small"><?= date('d.m.Y H:i', strtotime($h['created_at'])) ?></td>
                                        <td><?= $h['score'] ?> / <?= $h['total_questions'] ?></td>
                                        <td>
                                            <span class="fw-bold <?= $percent >= 70 ? 'text-success' : 'text-danger' ?>"><?= round($percent, 1) ?>%</span>
                                        </td>
                                        <td><span class="badge rounded-pill <?= $statusClass ?> bg-opacity-10 text-bg-light" style="color: <?= $percent >= 70 ? 'green' : 'red' ?> !important; background-color: rgba(<?= $percent >= 70 ? '40, 167, 69' : '220, 53, 69' ?>, 0.1) !important;"><?= $statusText ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <script>
        // 1. Sidebar Toggle
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // 2. Dark Mode Logic
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }

        // Load saved theme
        if(localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }

        // 3. Chart.js Configuration
        const ctx = document.getElementById('userChart').getContext('2d');
        let gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(67, 97, 238, 0.5)');
        gradient.addColorStop(1, 'rgba(67, 97, 238, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= $c_labels ?>,
                datasets: [{
                    label: 'Natija %',
                    data: <?= $c_data ?>,
                    borderColor: '#4361ee',
                    backgroundColor: gradient,
                    borderWidth: 3,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#4361ee',
                    pointRadius: 4,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: { color: '#a3aed0' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#a3aed0' }
                    }
                }
            }
        });
    </script>
</body>
</html>