<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); // Login page
    exit();
}

 $user_id = (int) $_SESSION['user_id'];
 $user = [];
 $tests = [];
 $news = [];

// Foydalanuvchi ma'lumotlari
 $sql_user = "SELECT * FROM users WHERE id = $user_id";
 $result_user = $conn->query($sql_user);

if ($result_user && $result_user->num_rows > 0) {
    $user = $result_user->fetch_assoc();
    $balance = $user['balance'] ?? 0;
    $level = $user['level'] ?? 'Start';
    $user_name = $user['name'] ?? 'Foydalanuvchi';
} else {
    session_destroy();
    header("Location: ../index.php");
    exit();
}

// Testlar ro'yxati
 $sql_tests = "SELECT t.*, 
            (SELECT COUNT(*) FROM user_purchases up WHERE up.test_id = t.id AND up.user_id = $user_id) as is_purchased
            FROM tests t
            ORDER BY t.id DESC LIMIT 6"; 
 $result_tests = $conn->query($sql_tests);
if ($result_tests) {
    $tests = $result_tests->fetch_all(MYSQLI_ASSOC);
}

// Yangiliklar
//  $sql_news = "SELECT * FROM news ORDER BY created_at DESC LIMIT 3";
//  $result_news = $conn->query($sql_news);
// if ($result_news) {
//     $news = $result_news->fetch_all(MYSQLI_ASSOC);
// }

// Statistika
 $sql_completed = "SELECT COUNT(*) as count FROM user_results WHERE user_id = $user_id";
 $result_completed = $conn->query($sql_completed);
 $completed_tests = $result_completed ? $result_completed->fetch_assoc()['count'] : 0;
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Testo.uz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary: #7209b7;
            --success: #4cc9f0;
            --warning: #f8961e;
            --danger: #f94144;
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

        /* ========== SIDEBAR STYLES (UPDATED) ========== */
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

        .user-info-sidebar {
            padding: 1.25rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            margin-top: auto;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .user-avatar {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--success) 100%);
            border-radius: 12px; /* Rounded rectangle avatar */
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; font-weight: bold; color: white;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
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
            background: rgba(0,0,0,0.5);
            z-index: 1040;
            opacity: 0;
            transition: opacity 0.3s;
            backdrop-filter: blur(2px);
        }

        .sidebar-overlay.active { display: block; opacity: 1; }

        /* Cards */
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .balance-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .balance-card::before {
            content: ''; position: absolute; top: -50%; right: -20%;
            width: 200px; height: 200px;
            background: rgba(255, 255, 255, 0.1); border-radius: 50%;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 60px; height: 60px;
            border-radius: 15px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
        }

        .teacher-banner {
            background: linear-gradient(135deg, #4361ee 0%, #7209b7 100%);
            border-radius: var(--radius-lg);
            padding: 2rem;
            color: white;
            margin-bottom: 1.5rem; 
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .btn-custom-primary {
            background: white; color: var(--primary);
            border: none; padding: 0.75rem 1.5rem;
            border-radius: 50px; font-weight: 700;
            transition: var(--transition);
        }
        
        .btn-custom-primary:hover {
            transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .tests-grid, .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .test-card, .news-card {
            padding: 1.5rem;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .news-image { height: 180px; width: 100%; object-fit: cover; border-radius: var(--radius) var(--radius) 0 0; }
        
        .telegram-card {
            background: #fff;
            border-left: 5px solid #0088cc;
            margin-bottom: 2.5rem;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }

            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 4rem; 
            }

            .menu-toggle { display: flex; align-items: center; justify-content: center; }
            
            .teacher-banner {
                flex-direction: column;
                text-align: center;
                gap: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .balance-amount { font-size: 1.8rem; }
            .welcome-text h1 { font-size: 1.4rem; }
            .stats-grid, .tests-grid, .news-grid { grid-template-columns: 1fr; }
        }

        .fade-in { animation: fadeIn 0.5s ease forwards; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>

<body>
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>
    
    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <i class="fas fa-graduation-cap"></i>
            <span>Testo.uz</span>
        </div>

        <div class="nav flex-column">
            <a href="../dashboard" class="nav-link"><i class="fas fa-home"></i> Bosh sahifa</a>
            <a href="../block_test" class="nav-link"><i class="fas fa-file-alt"></i> Blok test</a>
            <a href="../tests" class="nav-link"><i class="fas fa-file-alt"></i> Testlar</a>
            <a href="../profile" class="nav-link"><i class="fas fa-user"></i> Profil</a>
            <a href="../wallet" class="nav-link"><i class="fas fa-wallet"></i> Hamyon</a>
            <a href="../settings" class="nav-link"><i class="fas fa-cog"></i> Sozlamalar</a>
            <a href="../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        </div>

        <div class="user-info-sidebar">
             <div class="d-flex align-items-center">
                <div class="user-avatar me-3">
                    <?php echo mb_substr($user_name, 0, 1); ?>
                </div>
                <div>
                    <div class="fw-bold text-white small"><?php echo htmlspecialchars($user_name); ?></div>
                    <div class="text-muted small"><?php echo $balance; ?> so'm</div>
                </div>
            </div>
        </div>
    </nav>
    <!-- NAVBAR TUGADI -->

    <main class="main-content">
        <div class="top-bar mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="welcome-text">
                <h1>Xush kelibsiz, <?php echo explode(' ', $user_name)[0]; ?>! 👋</h1>
                <p class="text-muted mb-0">Bugun bilimingizni yanada oshirish uchun ajoyib kun</p>
            </div>
            <div class="date-badge bg-white shadow-sm rounded-pill px-3 py-2">
                <i class="far fa-calendar-alt me-2 text-primary"></i>
                <span><?php echo date('d.m.Y'); ?></span>
            </div>
        </div>

        <div class="teacher-banner fade-in">
            <div class="position-relative z-1">
                <h2 class="h3 fw-bold mb-2">O'qituvchi bo'ling 🎓</h2>
                <p class="opacity-75 mb-3">Platformada o'z bilimlaringizni baham ko'ring va daromad qiling.</p>
                <button class="btn-custom-primary" onclick="openTeacherModal()">
                    <i class="fas fa-paper-plane me-2"></i> Ariza yuborish
                </button>
            </div>
            <i class="fas fa-chalkboard-teacher banner-icon d-none d-lg-block" style="font-size: 5rem; opacity: 0.2; position: absolute; right: 40px;"></i>
        </div>

        <!-- Yangi Telegram Kanal Card -->
        <div class="glass-card telegram-card fade-in p-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: rgba(0, 136, 204, 0.1); color: #0088cc;">
                        <i class="fab fa-telegram"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold">Rasmiy kanalimiz</h6>
                        <small class="text-muted">Eng so'nggi yangiliklar va eslatmalar</small>
                    </div>
                </div>
                <a href="#" target="_blank" class="btn btn-sm rounded-pill px-4 fw-bold" style="background: #0088cc; color: white;">
                    Obuna bo'lish
                </a>
            </div>
        </div>

        <!-- News Section -->
        <div class="fade-in">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h4 fw-bold"><i class="fas fa-newspaper me-2 text-primary"></i> Yangiliklar</h2>
            </div>

            <div class="news-grid">
                <?php if (!empty($news)): ?>
                    <?php foreach ($news as $item): ?>
                        <div class="news-card glass-card p-0 overflow-hidden">
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" class="news-image" alt="News">
                            <div class="p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-light text-muted">
                                        <i class="far fa-clock me-1"></i> <?php echo date("d.m.Y", strtotime($item['created_at'])); ?>
                                    </span>
                                </div>
                                <h6 class="fw-bold"><?php echo htmlspecialchars($item['title']); ?></h6>
                                <p class="text-muted small">
                                    <?php echo substr(strip_tags($item['content']), 0, 100) . '...'; ?>
                                </p>
                                <button class="btn btn-sm btn-link p-0 text-primary text-decoration-none" onclick="showNewsDetail(<?php echo $item['id']; ?>)">
                                    To'liq o'qish <i class="fas fa-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted p-5 w-100">
                        <i class="fas fa-newspaper fa-3x mb-3"></i>
                        <p>Yangiliklar topilmadi</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div class="modal fade" id="teacherModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header bg-primary text-white border-0 rounded-top-4">
                    <h5 class="modal-title"><i class="fas fa-chalkboard-teacher me-2"></i> O'qituvchilikka ariza</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="teacherForm">
                        <div class="mb-3">
                            <label class="form-label">Ism Familiya</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_name); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Telefon</label>
                            <input type="tel" class="form-control" placeholder="+998 __ ___ __ __" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mutaxassislik</label>
                            <select class="form-select" required>
                                <option value="" selected>Tanlang...</option>
                                <option>Matematika</option>
                                <option>Ona tili</option>
                                <option>Ingliz tili</option>
                                <option>Fizika</option>
                            </select>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary rounded-pill py-2">Yuborish</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="newsDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="newsModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <img id="newsModalImage" class="img-fluid rounded mb-3 w-100" src="" alt="">
                    <div class="text-muted mb-3">
                        <i class="far fa-calendar me-1"></i> <span id="newsModalDate"></span>
                    </div>
                    <div id="newsModalContent" style="line-height: 1.7;"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        // Active Link Highlighter (Qaysi sahifada ekanligini avto-aniqlash)
        document.addEventListener('DOMContentLoaded', function() {
            const currentPath = window.location.pathname; // Masalan: /dashboard yoki /tests
            const navLinks = document.querySelectorAll('.sidebar .nav-link');

            navLinks.forEach(link => {
                // link.href to'liq URL qaytaradi (masalan, http://localhost/dashboard)
                // shuning uchun pathni solishtiramiz
                if (link.href.includes(currentPath)) {
                    // Agar hozirgi sahifa linkda mavjud bo'lsa
                    // 'logout' uchun alohida tekshirish
                    if (!link.href.includes('logout')) {
                         link.classList.add('active');
                    }
                }
            });
        });

        function openTeacherModal() {
             window.location.href = "https://t.me/Baxriddinovich_dev";
        }

        function buyTest(testId, price) {
            if (confirm(`Test narxi: ${price} so'm. Sotib olasizmi?`)) {
                fetch('buy_test.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `test_id=${testId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Muvaffaqiyatli sotib olindi!');
                        location.reload();
                    } else {
                        alert('Xatolik: ' + (data.message || 'Balans yetarli emas'));
                    }
                })
                .catch(() => alert('Server xatosi'));
            }
        }

        function showNewsDetail(newsId) {
            fetch('../get_news.php?id=' + newsId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('newsModalTitle').textContent = data.news.title;
                        document.getElementById('newsModalImage').src = data.news.image_url;
                        document.getElementById('newsModalDate').textContent = data.news.date;
                        document.getElementById('newsModalContent').innerHTML = data.news.content;
                        new bootstrap.Modal(document.getElementById('newsDetailModal')).show();
                    }
                });
        }

        document.getElementById('teacherForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Arizangiz qabul qilindi! Tez orada mutaxassislar bog\'lanadi.');
            bootstrap.Modal.getInstance(document.getElementById('teacherModal')).hide();
        });
    </script>
</body>
</html>