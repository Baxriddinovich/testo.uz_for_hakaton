    <?php
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    session_start();
    require_once 'config/db.php';

    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit();
    }

    $user_id = (int) $_SESSION['user_id'];
    $user = [];
    $tests = [];
    $news = [];

    $sql_user = "SELECT * FROM users WHERE id = $user_id";
    $result_user = $conn->query($sql_user);

    if ($result_user && $result_user->num_rows > 0) {
        $user = $result_user->fetch_assoc();
        $balance = $user['balance'] ?? 0;
        $level = $user['level'] ?? 'Start';
        $user_name = $user['name'] ?? 'Foydalanuvchi';
    } else {
        session_destroy();
        header("Location: index.php");
        exit();
    }

    $sql_tests = "SELECT t.*, 
                (SELECT COUNT(*) FROM user_purchases up WHERE up.test_id = t.id AND up.user_id = $user_id) as is_purchased
                FROM tests t
                ORDER BY t.id DESC";

    $result_tests = $conn->query($sql_tests);

    if ($result_tests) {
        $tests = $result_tests->fetch_all(MYSQLI_ASSOC);
    } else {
        $tests = [];
    }

    $sql_news = "SELECT * FROM news ORDER BY created_at DESC LIMIT 3";
    $result_news = $conn->query($sql_news);

    if ($result_news) {
        $news = $result_news->fetch_all(MYSQLI_ASSOC);
    } else {
        $news = [];
    }
    $sql_completed = "SELECT COUNT(*) as count FROM user_results WHERE user_id = $user_id";
    $result_completed = $conn->query($sql_completed);
    $completed_tests = $result_completed ? $result_completed->fetch_assoc()['count'] : 0;
    ?>

    <!DOCTYPE html>
    <html lang="uz">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dashboard | Mock-exam.UZ</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
            rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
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

            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
                color: var(--dark);
                min-height: 100vh;
                overflow-x: hidden;
            }

            /* Sidebar */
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

            /* User Info Sidebar */
            .user-info-sidebar {
                padding: 1.5rem;
                background: rgba(255, 255, 255, 0.05);
                border-radius: var(--radius);
                margin-top: auto;
                margin-bottom: 1rem;
            }

            .user-avatar {
                width: 60px;
                height: 60px;
                background: linear-gradient(135deg, var(--primary) 0%, var(--success) 100%);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.5rem;
                font-weight: bold;
                margin-bottom: 1rem;
                color: white;
            }

            .user-name {
                font-size: 1.1rem;
                font-weight: 600;
                margin-bottom: 0.25rem;
            }

            .user-level {
                color: var(--success);
                font-size: 0.9rem;
                font-weight: 500;
            }

            /* Main Content */
            .main-content {
                margin-left: 280px;
                padding: 2rem;
                min-height: 100vh;
            }

            /* Top Bar */
            .top-bar {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 2rem;
                padding: 1rem 0;
            }

            .welcome-text h1 {
                font-size: 2rem;
                font-weight: 800;
                background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                margin-bottom: 0.5rem;
            }

            .welcome-text p {
                color: #6c757d;
                font-size: 1rem;
            }

            .date-badge {
                background: white;
                padding: 0.75rem 1.5rem;
                border-radius: 50px;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
                font-weight: 600;
                color: var(--dark);
                display: flex;
                align-items: center;
                gap: 8px;
            }

            /* --- Teacher Banner (New Section) --- */
            .teacher-banner {
                background: linear-gradient(135deg, #4361ee 0%, #3f37c9 50%, #7209b7 100%);
                border-radius: var(--radius-lg);
                padding: 2.5rem;
                color: white;
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 2.5rem;
                position: relative;
                overflow: hidden;
                box-shadow: 0 10px 30px rgba(67, 97, 238, 0.3);
            }

            .teacher-banner::before {
                content: '';
                position: absolute;
                top: -50px;
                right: -50px;
                width: 200px;
                height: 200px;
                background: rgba(255, 255, 255, 0.1);
                border-radius: 50%;
            }

            .teacher-banner::after {
                content: '';
                position: absolute;
                bottom: -30px;
                left: -30px;
                width: 150px;
                height: 150px;
                background: rgba(255, 255, 255, 0.05);
                border-radius: 50%;
            }

            .banner-content {
                position: relative;
                z-index: 2;
                max-width: 600px;
            }

            .banner-title {
                font-size: 1.75rem;
                font-weight: 800;
                margin-bottom: 0.75rem;
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .banner-desc {
                font-size: 1rem;
                opacity: 0.9;
                margin-bottom: 1.5rem;
                line-height: 1.6;
            }

            .btn-teacher-apply {
                background: white;
                color: var(--primary);
                border: none;
                padding: 0.75rem 2rem;
                border-radius: 50px;
                font-weight: 700;
                font-size: 1rem;
                transition: var(--transition);
                display: inline-flex;
                align-items: center;
                gap: 8px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            }

            .btn-teacher-apply:hover {
                transform: translateY(-3px);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
                background: var(--light);
            }

            .banner-icon {
                font-size: 8rem;
                opacity: 0.15;
                position: absolute;
                right: 20px;
                top: 50%;
                transform: translateY(-50%);
            }

            /* --- End Teacher Banner --- */

            /* Stats Cards */
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 1.5rem;
                margin-bottom: 2rem;
            }

            .glass-card {
                background: rgba(255, 255, 255, 0.85);
                backdrop-filter: blur(10px);
                border-radius: var(--radius-lg);
                border: 1px solid rgba(255, 255, 255, 0.2);
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
                transition: var(--transition);
            }

            .glass-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            }

            .balance-card {
                grid-column: span 2;
                background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
                color: white;
                padding: 2rem;
                border-radius: var(--radius-lg);
                position: relative;
                overflow: hidden;
                border: none;
            }

            .balance-card::before {
                content: '';
                position: absolute;
                top: -50%;
                right: -20%;
                width: 200px;
                height: 200px;
                background: rgba(255, 255, 255, 0.1);
                border-radius: 50%;
            }

            .balance-label {
                color: rgba(255, 255, 255, 0.9);
                font-size: 0.875rem;
                margin-bottom: 0.5rem;
            }

            .balance-amount {
                font-size: 2.5rem;
                font-weight: 800;
                margin-bottom: 1.5rem;
            }

            .btn-recharge {
                background: white;
                color: var(--primary);
                border: none;
                padding: 0.75rem 1.5rem;
                border-radius: 50px;
                font-weight: 600;
                transition: var(--transition);
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }

            .btn-recharge:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
                color: var(--primary);
            }

            .stat-card {
                padding: 1.5rem;
                display: flex;
                align-items: center;
                gap: 1rem;
            }

            .stat-icon {
                width: 60px;
                height: 60px;
                border-radius: 15px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.5rem;
            }

            .stat-content h3 {
                font-size: 1.75rem;
                font-weight: 800;
                margin-bottom: 0.25rem;
                color: var(--dark);
            }

            .stat-content p {
                color: #6c757d;
                font-size: 0.875rem;
                margin: 0;
            }

            /* Tests Grid */
            .section-title {
                font-size: 1.5rem;
                font-weight: 700;
                color: var(--dark);
                margin-bottom: 1.5rem;
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .tests-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 1.5rem;
                margin-bottom: 3rem;
            }

            .test-card {
                padding: 1.5rem;
            }

            .test-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 1rem;
            }

            .test-icon {
                width: 50px;
                height: 50px;
                border-radius: 12px;
                background: linear-gradient(135deg, var(--primary) 0%, var(--success) 100%);
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                font-size: 1.25rem;
            }

            .price-badge {
                padding: 0.5rem 1rem;
                border-radius: 50px;
                font-weight: 600;
                font-size: 0.875rem;
            }

            .price-free {
                background: rgba(52, 211, 153, 0.2);
                color: #10b981;
            }

            .price-paid {
                background: rgba(245, 158, 11, 0.2);
                color: #f59e0b;
            }

            .test-title {
                font-size: 1.25rem;
                font-weight: 700;
                margin-bottom: 0.75rem;
                color: var(--dark);
            }

            .test-description {
                color: #6c757d;
                font-size: 0.875rem;
                line-height: 1.5;
                margin-bottom: 1.5rem;
            }

            .test-meta {
                display: flex;
                gap: 1rem;
                margin-bottom: 1.5rem;
            }

            .meta-item {
                display: flex;
                align-items: center;
                gap: 6px;
                color: #6c757d;
                font-size: 0.875rem;
            }

            .test-actions {
                display: flex;
                gap: 1rem;
            }

            .btn-start {
                flex: 1;
                background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
                border: none;
                color: white;
                padding: 0.75rem;
                border-radius: var(--radius);
                font-weight: 600;
                transition: var(--transition);
                text-decoration: none;
                display: inline-block;
                text-align: center;
            }

            .btn-start:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
                color: white;
            }

            .btn-buy {
                flex: 1;
                background: white;
                border: 2px solid var(--primary);
                color: var(--primary);
                padding: 0.75rem;
                border-radius: var(--radius);
                font-weight: 600;
                transition: var(--transition);
                cursor: pointer;
                text-align: center;
            }

            .btn-buy:hover {
                background: var(--primary);
                color: white;
            }

            /* News Cards */
            .news-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 1.5rem;
                margin-bottom: 2rem;
            }

            .news-card {
                background: white;
                border-radius: var(--radius-lg);
                overflow: hidden;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
                transition: var(--transition);
            }

            .news-card:hover {
                transform: translateY(-8px);
                box-shadow: 0 15px 35px rgba(67, 97, 238, 0.1);
            }

            .news-image {
                height: 180px;
                width: 100%;
                object-fit: cover;
            }

            .news-content {
                padding: 1.5rem;
            }

            .news-date {
                position: absolute;
                top: 15px;
                right: 15px;
                background: rgba(255, 255, 255, 0.95);
                padding: 0.4rem 1rem;
                border-radius: 50px;
                font-size: 0.8rem;
                font-weight: 600;
                color: var(--primary);
            }

            .news-title {
                font-size: 1.1rem;
                font-weight: 700;
                margin-bottom: 0.75rem;
                color: var(--dark);
            }

            .news-excerpt {
                color: #6c757d;
                font-size: 0.875rem;
                line-height: 1.5;
                margin-bottom: 1.5rem;  
            }

            .btn-read-more {
                background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
                color: white;
                border: none;
                padding: 0.5rem 1.5rem;
                border-radius: 50px;
                font-weight: 600;
                transition: var(--transition);
                font-size: 0.875rem;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }

            .btn-read-more:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
                color: white;
            }

            /* Empty States */
            .empty-state {
                text-align: center;
                padding: 3rem 2rem;
                background: white;
                border-radius: var(--radius-lg);
                grid-column: 1 / -1;
            }

            .empty-state i {
                font-size: 3rem;
                color: #dee2e6;
                margin-bottom: 1rem;
            }

            .empty-state h4 {
                color: #6c757d;
                margin-bottom: 0.5rem;
            }

            .empty-state p {
                color: #adb5bd;
            }

            /* Mobile Menu Button */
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
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
                cursor: pointer;
                font-size: 1.25rem;
            }

            /* Overlay */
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

            /* Modals */
            .news-modal .modal-content, 
            .teacher-modal .modal-content {
                border-radius: var(--radius-lg);
                border: none;
            }

            .news-modal .modal-header,
            .teacher-modal .modal-header {
                background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
                color: white;
                border-top-left-radius: var(--radius-lg);
                border-top-right-radius: var(--radius-lg);
            }
            
            .form-control:focus {
                border-color: var(--primary);
                box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
            }

            .news-modal .modal-body img {
                max-height: 300px;
                object-fit: cover;
                border-radius: var(--radius);
                margin-bottom: 1.5rem;
            }

            /* Responsive */
            @media (max-width: 1200px) {
                .balance-card {
                    grid-column: 1 / -1;
                }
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
                    padding-top: 4rem;
                }

                .menu-toggle {
                    display: block;
                }

                .sidebar-overlay.active {
                    display: block;
                }
                
                .teacher-banner {
                    flex-direction: column;
                    text-align: center;
                }
                
                .banner-title {
                    justify-content: center;
                }
            }

            @media (max-width: 768px) {
                .top-bar {
                    flex-direction: column;
                    align-items: flex-start;
                    gap: 1rem;
                }

                .stats-grid {
                    grid-template-columns: 1fr;
                }

                .tests-grid,
                .news-grid {
                    grid-template-columns: 1fr;
                }

                .test-actions {
                    flex-direction: column;
                }

                .date-badge {
                    align-self: flex-start;
                }
                
                .banner-icon {
                    font-size: 5rem;
                    top: 10px;
                }
            }

            @media (max-width: 576px) {
                .main-content {
                    padding: 1rem;
                    padding-top: 4rem;
                }

                .welcome-text h1 {
                    font-size: 1.5rem;
                }

                .balance-amount {
                    font-size: 2rem;
                }
                
                .teacher-banner {
                    padding: 1.5rem;
                }
                
                .banner-title {
                    font-size: 1.4rem;
                }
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
                <span>Mock-exam.uz</span>
            </div>

            <div class="nav-section">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-home"></i> Asosiy
                </a>
                 <!-- <a href="profile" class="nav-link d-flex align-items-center">
                    <i class="fas fa-user-circle me-2"></i>
            <span>Profil</span>-->
                </a>
                <a href="tests.php" class="nav-link">
                    <i class="fas fa-book-open"></i> Testlar
                </a>
                <!-- <a href="news.php" class="nav-link">
                <i class="fas fa-newspaper"></i> Yangiliklar
            </a>
            <a href="my-results.php" class="nav-link">
                <i class="fas fa-chart-line"></i> Natijalarim
            </a>
                <a href="wallet.php" class="nav-link">
                    <i class="fas fa-wallet"></i> Hamyon
                </a>-->
                <!-- <a href="settings.php" class="nav-link">
                <i class="fas fa-cog"></i> Sozlamalar
            </a>  -->
            </div>

            <!-- Sidebar User Info (Optional Visual Addition) -->
            

            <a href="logout.php" class="nav-link" style="background: rgba(255,255,255,0.1);">
                <i class="fas fa-sign-out-alt"></i> Chiqish
            </a>
        </nav>

        <main class="main-content">
            <div class="top-bar">
                <div class="welcome-text">
                    <h1>Xush kelibsiz, <?php echo explode(' ', $user_name)[0]; ?>! 👋</h1>
                    <p>Bugun bilimingizni yanada oshirish uchun ajoyib kun</p>
                </div>
                <div class="date-badge">
                    <i class="far fa-calendar-alt"></i>
                    <span><?php echo date('d.m.Y'); ?></span>
                </div>
            </div>

            <!-- NEW: Teacher Banner -->
            <div class="teacher-banner">
                <div class="banner-content">
                    <h2 class="banner-title">O'qituvchi bo'ling</h2>
                    <p class="banner-desc">
                        Mock-exam.uz platformasida o'z bilimlaringizni baham ko'ring. Minglab o'quvchilarga testlar tuzing va shu orqali real daromadga erishingiz mumkin.
                    </p>
                    <a href="https://t.me/Baxriddinovich_dev" target="_blank" class="btn-teacher-apply">
            <i class="fas fa-paper-plane"></i> Ariza yuborish
                    </a>

                </div>
                <i class="fas fa-chalkboard-teacher banner-icon"></i>
            </div>
            <!-- End Teacher Banner -->

            <div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="section-title">
                        <i class="fas fa-newspaper"></i> So'nggi Yangiliklar
                    </h2>

                </div>

                <div class="news-grid">
                    <?php if (!empty($news)): ?>
                        <?php foreach ($news as $item): ?>
                            <div class="news-card">
                                <div class="position-relative">
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" class="news-image"
                                        alt="<?php echo htmlspecialchars($item['title']); ?>">
                                    <div class="news-date">
                                        <?php echo date("d.m.Y", strtotime($item['created_at'])); ?>
                                    </div>
                                </div>
                                <div class="news-content">
                                    <h4 class="news-title"><?php echo htmlspecialchars($item['title']); ?></h4>
                                    <p class="news-excerpt">
                                        <?php
                                        $content = strip_tags($item['content']);
                                        echo (strlen($content) > 120) ? substr($content, 0, 120) . '...' : $content;
                                        ?>
                                    </p>
                                    <button class="btn-read-more" onclick="showNewsDetail(<?php echo $item['id']; ?>)">
                                        <i class="fas fa-book-open"></i> To'liq o'qish
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-newspaper"></i>
                            <h4>Hozircha yangiliklar mavjud emas</h4>
                            <p>Tez orada yangi yangiliklar qo'shiladi</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <!-- News Detail Modal -->
        <div class="modal fade news-modal" id="newsDetailModal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="newsModalTitle"></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <img id="newsModalImage" class="img-fluid rounded mb-3 w-100" alt="">
                        <div class="mb-3 text-muted">
                            <i class="far fa-calendar me-1"></i>
                            <span id="newsModalDate"></span> |
                            <i class="far fa-clock me-1 ms-3"></i>
                            <span id="newsModalTime"></span>
                        </div>
                        <div id="newsModalContent" class="news-content-detail" style="line-height: 1.8;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Yopish</button>
                        <button type="button" class="btn btn-primary" onclick="shareNews()">
                            <i class="fas fa-share-alt me-1"></i> Ulashish
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- NEW: Teacher Application Modal -->
        <div class="modal fade teacher-modal" id="teacherModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-chalkboard-teacher me-2"></i>O'qituvchilikka ariza</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="teacherForm">
                            <div class="mb-3">
                                <label for="teacherName" class="form-label">To'liq ismingiz</label>
                                <input type="text" class="form-control" id="teacherName" value="<?php echo htmlspecialchars($user_name); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="teacherPhone" class="form-label">Telefon raqam</label>
                                <input type="tel" class="form-control" id="teacherPhone" placeholder="+998 90 123 45 67" required>
                            </div>
                            <div class="mb-3">
                                <label for="teacherSubject" class="form-label">Fan (Mutaxassislik)</label>
                                <select class="form-select" id="teacherSubject" required>
                                    <option value="" selected>Tanlang...</option>
                                    <option value="matematika">Matematika</option>
                                    <option value="ona-tili">Ona tili va adabiyot</option>
                                    <option value="ingliz-tili">Ingliz tili</option>
                                    <option value="tarix">Tarix</option>
                                    <option value="biologiya">Biologiya</option>
                                    <option value="boshqa">Boshqa</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="teacherBio" class="form-label">O'zingiz haqingizda qisqacha</label>
                                <textarea class="form-control" id="teacherBio" rows="3" placeholder="Tajriba, ish joyi va h.k..." required></textarea>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-check-circle me-2"></i>Arizani yuborish
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            function toggleSidebar() {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('overlay');

                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            }

            document.addEventListener('click', function (event) {
                const sidebar = document.getElementById('sidebar');
                const menuToggle = document.querySelector('.menu-toggle');

                if (window.innerWidth <= 992 &&
                    !sidebar.contains(event.target) &&
                    !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('active');
                    document.getElementById('overlay').classList.remove('active');
                }
            });

            function buyTest(testId, price) {
                if (confirm(`Ushbu testni ${price.toLocaleString()} UZS evaziga sotib olishni xohlaysizmi?`)) {
                    fetch('buy_test.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `test_id=${testId}`
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('Test muvaffaqiyatli sotib olindi!');
                                location.reload();
                            } else {
                                alert('Xatolik: ' + (data.message || 'Balans yetarli emas'));
                            }
                        })
                        .catch(error => {
                            console.error('Xatolik:', error);
                            alert('Server xatosi');
                        });
                }
            }

            function showNewsDetail(newsId) {
                fetch('get_news.php?id=' + newsId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('newsModalTitle').textContent = data.news.title;
                            document.getElementById('newsModalImage').src = data.news.image_url;
                            document.getElementById('newsModalDate').textContent = data.news.date;
                            document.getElementById('newsModalTime').textContent = data.news.time;
                            document.getElementById('newsModalContent').innerHTML = data.news.content.replace(/\n/g, '<br>');

                            const modal = new bootstrap.Modal(document.getElementById('newsDetailModal'));
                            modal.show();
                        } else {
                            alert('Yangilik topilmadi');
                        }
                    })
                    .catch(error => {
                        console.error('Xatolik:', error);
                        alert('Yangilik yuklashda xatolik');
                    });
            }

            function shareNews() {
                const title = document.getElementById('newsModalTitle').textContent;

                if (navigator.share) {
                    navigator.share({
                        title: title,
                        text: 'Mock-exam.uz platformasidagi yangilik',
                        url: window.location.href
                    })
                        .then(() => console.log('Muvaffaqiyatli ulashildi'))
                        .catch(error => console.log('Ulashishda xatolik:', error));
                } else {
                    alert('Ulashish funksiyasi brauzeringizda mavjud emas. Manzilni nusxalash uchun CTRL+C bosing.');
                }
            }

            // --- Teacher Modal Logic ---
            function openTeacherModal() {
                const modal = new bootstrap.Modal(document.getElementById('teacherModal'));
                modal.show();
            }

            document.getElementById('teacherForm').addEventListener('submit', function(e) {
                e.preventDefault();
                // Here you would normally send data via AJAX to a PHP file
                // For demo purposes:
                const btn = this.querySelector('button[type="submit"]');
                const originalText = btn.innerHTML;
                
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Yuborilmoqda...';
                btn.disabled = true;

                setTimeout(() => {
                    btn.innerHTML = '<i class="fas fa-check me-2"></i>Muvaffaqiyatli!';
                    btn.classList.remove('btn-primary');
                    btn.classList.add('btn-success');
                    
                    setTimeout(() => {
                        const modalEl = document.getElementById('teacherModal');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        modal.hide();
                        
                        // Reset button state after modal closes
                        setTimeout(() => {
                            btn.innerHTML = originalText;
                            btn.classList.remove('btn-success');
                            btn.classList.add('btn-primary');
                            btn.disabled = false;
                            document.getElementById('teacherForm').reset();
                        }, 500);
                    }, 1000);
                }, 1500);
            });

            setInterval(() => {
                fetch('check_news.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.new_news > 0) {
                            if (Notification.permission === "granted") {
                                new Notification(`Mock-exam.UZ: ${data.new_news} ta yangi yangilik`, {
                                    body: "Dashboardni yangilang",
                                    icon: "https://cdn-icons-png.flaticon.com/512/2232/2232688.png"
                                });
                            }
                        }
                    });
            }, 300000);
            if (Notification.permission === "default") {
                Notification.requestPermission();
            }
        </script>
    </body>

    </html>