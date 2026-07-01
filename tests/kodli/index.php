<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php"); // Login page path
    exit();
}

 $user_id = $_SESSION['user_id'];
 $user_name = $_SESSION['user_name'] ?? 'Foydalanuvchi';
 $test_id = isset($_GET['id']) ? (int) $_GET['id'] : null;
 $test = null;

if ($test_id) {
    $stmt = $conn->prepare("SELECT * FROM tests WHERE id = ?");
    $stmt->bind_param("i", $test_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $test = $result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testni Boshlash | Mock-exam.UZ</title>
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

        /* --- Main Content --- */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: margin-left 0.3s ease;
        }

        /* --- Mobile Toggle --- */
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

        /* --- Card Styles --- */
        .start-container {
            width: 100%;
            max-width: 500px;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
            padding: 3rem 2.5rem;
            padding-top: 4.5rem;
            position: relative;
            margin-top: 50px; /* Avatar uchun joy */
        }

        .avatar-box {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
            font-size: 36px;
            color: white;
            border: 5px solid #fff;
            position: absolute;
            left: 50%;
            top: 0;
            transform: translate(-50%, -50%);
            z-index: 10;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .info-item {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: var(--radius);
            text-align: center;
            border: 1px solid #e9ecef;
        }

        .code-input {
            width: 100%;
            padding: 1rem;
            font-size: 1.5rem;
            font-weight: 700;
            text-align: center;
            border: 2px solid #e9ecef;
            border-radius: var(--radius);
            letter-spacing: 5px;
            text-transform: uppercase;
            transition: var(--transition);
            background: #fff;
        }

        .code-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }

        .btn-start-pulse {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 1rem;
            width: 100%;
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: var(--radius);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            text-decoration: none;
            display: block;
        }
        
        .btn-start-pulse:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            color: white;
        }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }

            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 4rem;
            }

            .menu-toggle { display: flex; align-items: center; justify-content: center; }
            
            .glass-card {
                padding: 3rem 1.5rem;
                padding-top: 4rem;
                margin-top: 40px;
            }
            
            .avatar-box {
                width: 70px;
                height: 70px;
                font-size: 28px;
            }
        }

        @media (max-width: 576px) {
            .info-grid { grid-template-columns: 1fr; }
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
            <a href="../../tests" class="nav-link active"><i class="fas fa-file-alt"></i> Testlar</a>
            <a href="../../profile" class="nav-link"><i class="fas fa-user"></i> Profil</a>
            <a href="../../wallet" class="nav-link"><i class="fas fa-wallet"></i> Hamyon</a>
            <a href="../../settings" class="nav-link"><i class="fas fa-cog"></i> Sozlamalar</a>
            <a href="../../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        </div>
    </nav>

    <main class="main-content">
        <div class="start-container">

            <?php if ($test): ?>
                <div class="glass-card text-center">
                    <div class="avatar-box">
                        <i class="fas fa-rocket"></i>
                    </div>

                    <h5 class="text-muted text-uppercase small ls-1 mb-2 mt-2">Testga Tayyormisiz?</h5>
                    <h2 class="fw-bold mb-3 fs-4"><?php echo htmlspecialchars($test['title']); ?></h2>
                    <p class="text-muted mb-4 small"><?php echo htmlspecialchars($test['description'] ?? 'Testni muvaffaqiyatli topshiring!'); ?></p>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="text-primary fs-3 mb-1"><i class="far fa-clock"></i></div>
                            <div class="fw-bold"><?php echo $test['duration'] ?? 30; ?> daq</div>
                            <small class="text-muted">Davomiylik</small>
                        </div>
                        <div class="info-item">
                            <div class="text-primary fs-3 mb-1"><i class="far fa-question-circle"></i></div>
                            <div class="fw-bold"><?php echo $test['questions_count'] ?? 20; ?> ta</div>
                            <small class="text-muted">Savollar</small>
                        </div>
                    </div>

                    <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-start mb-4 small rounded-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Diqqat! Test boshlangandan so'ng ortga qaytib bo'lmaydi.
                    </div>

                    <a href="../quiz.php?id=<?php echo $test['id']; ?>" class="btn-start-pulse">
                        TESTNI BOSHLASH <i class="fas fa-arrow-right ms-2"></i>
                    </a>

                    <a href="../dashboard.php" class="btn btn-link text-muted mt-3 text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Bekor qilish
                    </a>
                </div>

            <?php else: ?>
                <div class="glass-card text-center">
                    <div class="avatar-box">
                        <i class="fas fa-key"></i>
                    </div>

                    <h5 class="text-muted text-uppercase small ls-1 mb-2 mt-2">Xush kelibsiz</h5>
                    <h3 class="fw-bold mb-2 fs-4"><?php echo htmlspecialchars($user_name); ?></h3>
                    <p class="text-muted mb-4 small">Testga kirish uchun maxsus kodni kiriting.</p>

                    <form action="../../start_test.php" method="POST">
                        <div class="mb-4">
                            <input type="text" name="test_code" class="code-input" placeholder="_ _ _ _ _ _" required
                                autocomplete="off" maxlength="10" id="testCodeInput">
                        </div>

                        <button type="submit" class="btn-start-pulse">
                            KIRISH <i class="fas fa-sign-in-alt ms-2"></i>
                        </button>
                    </form>

                    <a href="../dashboard.php" class="btn btn-link text-muted mt-3 text-decoration-none">
                        <i class="fas fa-home me-1"></i> Bosh sahifaga
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');

            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        const codeInput = document.getElementById('testCodeInput');
        if (codeInput) {
            codeInput.addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });
        }
    </script>

</body>
</html>