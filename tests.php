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
    <title>Testni Boshlash | EDU.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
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

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* --- Sidebar Styles --- */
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

        /* --- Mobile Toggle Button --- */
        .menu-toggle {
            display: none;
            /* Desktopda ko'rinmaydi */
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
        }

        /* --- Main Content --- */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            transition: var(--transition);
        }

        /* --- Glass Card & Content --- */
        .start-container {
            width: 100%;
            max-width: 550px;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 3rem;
        }

        .avatar-box {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: -70px auto 20px;
            /* Tepaga chiqarish */
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
            font-size: 32px;
            color: white;
            border: 4px solid #f5f7fa;
            /* Orqa fon rangi bilan bir xil */
            position: relative;
            z-index: 10;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .info-item {
            background: rgba(255, 255, 255, 0.6);
            padding: 0.8rem;
            border-radius: var(--radius);
            text-align: center;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .code-input {
            width: 100%;
            padding: 1rem;
            font-size: 1.25rem;
            font-weight: 700;
            text-align: center;
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: var(--radius);
            letter-spacing: 4px;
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
            animation: pulse 2s infinite;
            margin-top: 1rem;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(67, 97, 238, 0.4);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(67, 97, 238, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(67, 97, 238, 0);
            }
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
            }

            .menu-toggle {
                display: block;
            }

            .sidebar-overlay.active {
                display: block;
            }

            .glass-card {
                padding: 2rem 1.5rem;
                margin-top: 60px;
            }

            .avatar-box {
                margin-top: -60px;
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
            <span>EDU.UZ</span>
        </div>
        <div class="nav-section">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="tests.php" class="nav-link active">
                <i class="fas fa-book-open"></i> Testlar
            </a>
            <!-- <a href="my-results.php" class="nav-link">
            <i class="fas fa-chart-line"></i> Natijalarim
        </a>
        <a href="wallet.php" class="nav-link">
            <i class="fas fa-wallet"></i> Hamyon
        </a>
        <a href="settings.php" class="nav-link">
            <i class="fas fa-cog"></i> Sozlamalar
        </a> -->
            <a href="logout.php" class="nav-link" style="background: rgba(255,255,255,0.1);">
                <i class="fas fa-sign-out-alt"></i> Chiqish
            </a>
        </div>
    </nav>

    <main class="main-content">
        <div class="start-container">

            <?php if ($test): ?>
                <div class="glass-card text-center position-relative">
                    <div class="avatar-box">
                        <i class="fas fa-rocket"></i>
                    </div>

                    <h5 class="text-muted text-uppercase small ls-1 mb-2">Testga Tayyormisiz?</h5>
                    <h2 class="fw-bold mb-3 fs-3"><?php echo htmlspecialchars($test['title']); ?></h2>
                    <p class="text-muted mb-4 small"><?php echo htmlspecialchars($test['description']); ?></p>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="text-primary fs-4 mb-1"><i class="far fa-clock"></i></div>
                            <div class="fw-bold"><?php echo $test['duration']; ?> daq</div>
                        </div>
                        <div class="info-item">
                            <div class="text-primary fs-4 mb-1"><i class="far fa-question-circle"></i></div>
                            <div class="fw-bold"><?php echo $test['questions_count'] ?? 20; ?> ta</div>
                        </div>
                    </div>

                    <div class="alert alert-warning border-0 bg-opacity-10 text-start mb-4" style="font-size: 0.85rem;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Test boshlangandan so'ng ortga qaytib bo'lmaydi.
                    </div>

                    <a href="quiz.php?id=<?php echo $test['id']; ?>" class="btn-start-pulse text-decoration-none d-block">
                        TESTNI BOSHLASH <i class="fas fa-arrow-right ms-2"></i>
                    </a>

                    <a href="dashboard.php" class="btn btn-link text-muted mt-3 text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Bekor qilish
                    </a>
                </div>

            <?php else: ?>
                <!-- 2-SENARIY: ID yo'q (Kod kiritish rejimi) -->
                <div class="glass-card text-center position-relative">
                    <div class="avatar-box">
                        <i class="fas fa-key"></i>
                    </div>

                    <h5 class="text-muted text-uppercase small ls-1 mb-2">Xush kelibsiz</h5>
                    <h3 class="fw-bold mb-2 fs-3"><?php echo htmlspecialchars($user_name); ?></h3>
                    <p class="text-muted mb-4 small">Maxsus kodni kiriting.</p>

                    <form action="start_test.php" method="POST">
                        <div class="mb-4">
                            <input type="text" name="test_code" class="code-input" placeholder="KOD..." required
                                autocomplete="off" maxlength="10">
                        </div>

                        <button type="submit" class="btn-start-pulse">
                            KIRISH <i class="fas fa-sign-in-alt ms-2"></i>
                        </button>
                    </form>

                    <a href="dashboard.php" class="btn btn-link text-muted mt-3 text-decoration-none">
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
    </script>

</body>

</html>