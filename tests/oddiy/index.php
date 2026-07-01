<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../../config/db.php'; // Yo'lga e'tibor bering, bitta papka ichkarida bo'lgani uchun ../../

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php"); 
    exit();
}

// Bazadan fanlarni olish (Namuna sifatida massiv, bazadan olish kodi pastda izohda)
 $subjects = [
    ['id' => 1, 'name' => 'Matematika', 'icon' => 'fa-calculator', 'color' => '#3b82f6', 'count' => 15],
    ['id' => 2, 'name' => 'Fizika', 'icon' => 'fa-atom', 'color' => '#8b5cf6', 'count' => 10],
    ['id' => 3, 'name' => 'Ona tili', 'icon' => 'fa-book', 'color' => '#f59e0b', 'count' => 12],
    ['id' => 4, 'name' => 'Ingliz tili', 'icon' => 'fa-language', 'color' => '#10b981', 'count' => 20],
    ['id' => 5, 'name' => 'Tarix', 'icon' => 'fa-monument', 'color' => '#ef4444', 'count' => 8],
    ['id' => 6, 'name' => 'Biologiya', 'icon' => 'fa-dna', 'color' => '#ec4899', 'count' => 14],
];

/* 
// Agar bazadan olmoqchi bo'lsangiz:
 $stmt = $pdo->prepare("SELECT * FROM subjects WHERE status = 'active'");
 $stmt->execute();
 $subjects = $stmt->fetchAll();
*/

?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oddiy Testlar | Mock-exam.UZ</title>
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

        .nav-link.text-danger { color: #f87171 !important; }
        .nav-link.text-danger:hover { background: rgba(248, 113, 113, 0.1); }

        /* CONTENT */
        .main-content { margin-left: 280px; padding: 2rem; transition: margin-left 0.3s ease; }

        /* SUBJECT CARDS */
        .subject-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            height: 100%;
            position: relative;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        .subject-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.08);
            border-color: rgba(67, 97, 238, 0.3);
        }

        .subject-icon {
            width: 60px; height: 60px;
            border-radius: 15px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
            transition: var(--transition);
        }

        .subject-card:hover .subject-icon {
            transform: scale(1.1) rotate(-5deg);
        }

        .subject-info h5 { margin: 0; font-weight: 700; font-size: 1.1rem; }
        .subject-info p { margin: 0; font-size: 0.85rem; color: #6b7280; }

        .arrow-icon {
            margin-left: auto;
            color: #d1d5db;
            transition: var(--transition);
        }

        .subject-card:hover .arrow-icon {
            color: var(--primary);
            transform: translateX(5px);
        }

        .menu-toggle {
            display: none; position: fixed; top: 20px; left: 20px; z-index: 1100;
            background: white; color: var(--dark); border: none;
            width: 45px; height: 45px; border-radius: 12px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); cursor: pointer;
        }

        .sidebar-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); z-index: 1040; backdrop-filter: blur(2px);
        }
        .sidebar-overlay.active { display: block; opacity: 1; }

        .breadcrumb-item a { color: var(--primary); text-decoration: none; }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1rem; padding-top: 5rem; }
            .menu-toggle { display: flex; align-items: center; justify-content: center; }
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
            <span>Mock-exam.uz</span>
        </div>
        <div class="nav flex-column">
            <a href="../../dashboard" class="nav-link"><i class="fas fa-home"></i> Bosh sahifa</a>
            <a href="../index.php" class="nav-link active"><i class="fas fa-file-alt"></i> Testlar</a>
            <a href="../../profile" class="nav-link"><i class="fas fa-user"></i> Profil</a>
            <a href="../../wallet" class="nav-link"><i class="fas fa-wallet"></i> Hamyon</a>
            <a href="../../settings" class="nav-link"><i class="fas fa-cog"></i> Sozlamalar</a>
            <a href="../../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        </div>
    </nav>

    <main class="main-content">
        <div class="container-fluid">
            
            <!-- Breadcrumbs -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../index.php">Testlar</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Oddiy Testlar</li>
                </ol>
            </nav>

            <div class="mb-5">
                <h2 class="fw-bold">Fan yo'nalishini tanlang 📚</h2>
                <p class="text-muted">Bilimingizni sinab ko'rmoqchi bo'lgan fanni tanlang.</p>
            </div>

            <div class="row g-4">
                <?php foreach ($subjects as $subject): ?>
                <div class="col-lg-4 col-md-6">
                    <a href="tests.php?subject_id=<?php echo $subject['id']; ?>" class="subject-card">
                        <div class="subject-icon" style="background-color: <?php echo $subject['color']; ?>15; color: <?php echo $subject['color']; ?>;">
                            <i class="fas <?php echo $subject['icon']; ?>"></i>
                        </div>
                        <div class="subject-info">
                            <h5><?php echo $subject['name']; ?></h5>
                            <p><?php echo $subject['count']; ?> ta test mavjud</p>
                        </div>
                        <div class="arrow-icon">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Agar testlar yo'q bo'lsa -->
            <?php if (empty($subjects)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Hozircha fanlar qo'shilmagan.</p>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }
    </script>
</body>
</html>