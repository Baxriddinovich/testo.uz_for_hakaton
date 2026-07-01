<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php"); 
    exit();
}

 $user_name = $_SESSION['user_name'] ?? 'Foydalanuvchu';
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testlar Bo'limi | Testo.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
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
            transition: margin-left 0.3s ease;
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

        /* --- TEST CARDS --- */
        .test-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 2.5rem 2rem;
            height: 100%;
            position: relative;
            border: 1px solid rgba(255, 255, 255, 0.4);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            text-align: center;
            overflow: hidden;
        }

        .test-card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 5px;
            background: var(--accent-color);
        }

        .test-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border-color: var(--accent-color);
        }

        .icon-box {
            width: 80px;
            height: 80px;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: var(--accent-color);
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .test-card:hover .icon-box {
            background: var(--accent-color);
            color: white;
            transform: rotate(-5deg) scale(1.1);
            border-color: transparent;
        }

        .btn-action {
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--accent-color);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .btn-action:hover {
            transform: translateY(-2px);
            color: white;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .status-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            backdrop-filter: blur(5px);
        }

        /* Color Themes */
        .card-orange { --accent-color: #f59e0b; }
        .card-blue { --accent-color: #3b82f6; }
        .card-purple { --accent-color: #8b5cf6; }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1.5rem; padding-top: 5rem; }
            .menu-toggle { display: flex; align-items: center; justify-content: center; }
        }
    </style>
</head>

<body>

    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- NAVBAR QISMI -->
    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <i class="fas fa-graduation-cap"></i>
            <span>Testo.uz</span>
        </div>

        <div class="nav flex-column">
            <a href="../dashboard" class="nav-link"><i class="fas fa-home"></i> Bosh sahifa</a>
            <a href="../block_test" class="nav-link"><i class="fas fa-file-alt"></i> Blok test</a>
            <a href="index.php" class="nav-link active"><i class="fas fa-file-alt"></i> Testlar</a>
            <a href="../profile" class="nav-link"><i class="fas fa-user"></i> Profil</a>
            <a href="../wallet" class="nav-link"><i class="fas fa-wallet"></i> Hamyon</a>
            <a href="../settings" class="nav-link"><i class="fas fa-cog"></i> Sozlamalar</a>
            <a href="../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        </div>
    </nav>

    <main class="main-content">
        <div class="container-fluid">
            
            <div class="d-flex justify-content-between align-items-center mb-5 flex-wrap gap-3">
                <div>
                    <h2 class="fw-bold mb-1">Qaysi testni topshiramiz? 📝</h2>
                    <p class="text-muted mb-0">O'zingizga mos yo'nalishni tanlang va bilimingizni sinab ko'ring.</p>
                </div>
                <div class="date-badge bg-white shadow-sm rounded-pill px-3 py-2">
                    <i class="far fa-calendar-alt me-2 text-primary"></i>
                    <span><?php echo date('d.m.Y'); ?></span>
                </div>
            </div>

            <div class="row g-4">
                
                <!-- 1. Kodli Test -->
                <div class="col-md-6 col-xl-4">
                    <div class="test-card card-orange">
                        <span class="status-badge" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">Maxsus</span>
                        <div class="icon-box">
                            <i class="fas fa-fingerprint"></i>
                        </div>
                        <h4 class="fw-bold">Kodli Test</h4>
                        <p class="text-muted small mb-4 flex-grow-1">O'qituvchi tomonidan taqdim etilgan maxsus kod yordamida eksklyuziv testlarda qatnashing.</p>
                        <a href="kodli/index.php" class="btn-action">
                            Kirish <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>

                <!-- 2. Oddiy Test -->
                <div class="col-md-6 col-xl-4">
                    <div class="test-card card-blue">
                        <span class="status-badge" style="background: rgba(59, 130, 246, 0.15); color: #3b82f6;">Bepul</span>
                        <div class="icon-box">
                            <i class="fas fa-unlock-alt"></i>
                        </div>
                        <h4 class="fw-bold">Oddiy Test</h4>
                        <p class="text-muted small mb-4 flex-grow-1">Barcha fanlar bo'yicha ochiq testlar. Bilimingizni istalgan vaqtda bepul tekshirib ko'ring.</p>
                        <a href="oddiy/" class="btn-action">
                            Boshlash <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>

                <!-- 3. Pullik Test -->
                <div class="col-md-6 col-xl-4">
                    <div class="test-card card-purple">
                        <span class="status-badge" style="background: rgba(139, 92, 246, 0.15); color: #8b5cf6;">Premium</span>
                        <div class="icon-box">
                            <i class="fas fa-crown"></i>
                        </div>
                        <h4 class="fw-bold">Pullik Test</h4>
                        <p class="text-muted small mb-4 flex-grow-1">DTM darajasidagi savollar, batafsil tahlillar va sertifikatlarga ega bo'lish imkoniyati.</p>
                        <a href="pullik/" class="btn-action">
                            Sotib olish <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>

            </div>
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