<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once '../../config/db.php'; 
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php"); 
    exit();
}

 $premium_tests = [
    [
        'id' => 101,
        'title' => 'DTM Standart - Blok Test #1',
        'subject' => 'Majburiy fanlar + Matematika / Fizika',
        'price' => '5 000',
        'questions' => 90,
        'time' => 180,
        'badge' => 'Eng ommabop'
    ],
    [
        'id' => 102,
        'title' => 'IELTS Mock Exam - Full',
        'subject' => 'Listening, Reading, Writing',
        'price' => '15 000',
        'questions' => 80,
        'time' => 165,
        'badge' => 'Sertifikatli'
    ],
    [
        'id' => 103,
        'title' => 'Pre-DAAD Scholarship Test',
        'subject' => 'Nemis tili / Mantiqiy fikrlash',
        'price' => '10 000',
        'questions' => 45,
        'time' => 90,
        'badge' => 'Premium'
    ]
];
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pullik Testlar | Mock-exam.UZ</title>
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
            --accent-purple: #8b5cf6;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
            overflow-x: hidden;
        }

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

        .main-content { margin-left: 280px; padding: 2rem; min-height: 100vh; transition: margin-left 0.3s ease; }

        .menu-toggle {
            display: none; position: fixed; top: 20px; left: 20px; z-index: 1100;
            background: white; color: var(--dark); border: none;
            width: 45px; height: 45px; border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); cursor: pointer;
        }

        .sidebar-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5); z-index: 1040; backdrop-filter: blur(2px);
        }
        .sidebar-overlay.active { display: block; opacity: 1; }

        .premium-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(139, 92, 246, 0.15);
            padding: 2rem;
            height: 100%;
            transition: var(--transition);
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .premium-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(139, 92, 246, 0.15);
            border-color: var(--accent-purple);
        }

        .price-tag {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--accent-purple);
            margin-bottom: 1rem;
        }

        .price-tag span { font-size: 0.9rem; color: #6b7280; font-weight: 400; }

        .premium-badge {
            position: absolute; top: 15px; right: 15px;
            background: rgba(139, 92, 246, 0.1); color: var(--accent-purple);
            padding: 4px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 700;
        }

        .test-meta {
            display: flex; gap: 15px; font-size: 0.85rem; color: #6b7280; margin-bottom: 1.5rem;
        }

        .btn-buy {
            background: linear-gradient(90deg, var(--secondary) 0%, var(--accent-purple) 100%);
            color: white; border: none; border-radius: 12px;
            padding: 0.8rem; font-weight: 700; width: 100%;
            transition: var(--transition); text-decoration: none; text-align: center;
            margin-top: auto;
        }

        .btn-buy:hover { 
            opacity: 0.9; 
            color: white; 
            transform: scale(1.02); 
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.3);
        }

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
            
            <div class="mb-5">
                <h2 class="fw-bold mb-1">Premium Testlar <i class="fas fa-crown text-warning ms-2"></i></h2>
                <p class="text-muted">Eng yuqori sifatli savollar va batafsil tahlillarga ega bo'ling.</p>
            </div>

            <div class="row g-4">
                <?php foreach ($premium_tests as $test): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="premium-card">
                        <span class="premium-badge"><?php echo $test['badge']; ?></span>
                        <div class="price-tag"><?php echo $test['price']; ?> <span>so'm</span></div>
                        <h5 class="fw-bold mb-2"><?php echo $test['title']; ?></h5>
                        <p class="text-muted small mb-3"><?php echo $test['subject']; ?></p>
                        
                        <div class="test-meta mt-auto">
                            <span><i class="far fa-question-circle me-1"></i> <?php echo $test['questions']; ?> ta</span>
                            <span><i class="far fa-clock me-1"></i> <?php echo $test['time']; ?> daqiqa</span>
                        </div>

                        <a href="buy.php?id=<?php echo $test['id']; ?>" class="btn-buy">
                            Sotib olish
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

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