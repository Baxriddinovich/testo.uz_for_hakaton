<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
session_start();

require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
 $user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    $balance = $user['balance'] ?? 0;
    $user_name = $user['name'] ?? 'Foydalanuvchi';
    if (!empty($user['avatar']) && file_exists('uploads/' . $user['avatar'])) {
        $avatar = 'uploads/' . $user['avatar'];
    } else {
        $avatar = 'https://ui-avatars.com/api/?name=' . urlencode($user_name) . '&background=4361ee&color=fff&size=128';
    }
    $hist_sql = "SELECT * FROM payments WHERE user_id = ? AND status = 'success' ORDER BY created_at DESC LIMIT 8";
    $stmt_hist = $conn->prepare($hist_sql);
    $stmt_hist->bind_param("i", $user_id);
    $stmt_hist->execute();
    $history = $stmt_hist->get_result()->fetch_all(MYSQLI_ASSOC);

} catch (Exception $e) {
    die("Tizimda xatolik: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hamyon | EDU.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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

        /* --- Mobile Toggle Button --- */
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
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1040;
            backdrop-filter: blur(2px);
        }

        /* --- Main Content --- */
        .main-content {
            margin-left: 280px;
            padding: 2.5rem;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        /* --- Wallet Specific Styles --- */
        .id-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 24px;
            padding: 30px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(67, 97, 238, 0.25);
            margin-bottom: 2rem;
        }

        .user-avatar {
            width: 70px; height: 70px;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.3);
            object-fit: cover;
            background: white;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 2rem;
            transition: var(--transition);
        }

        .amount-option {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            font-weight: 700;
            transition: var(--transition);
            background: white;
        }

        .amount-option:hover, .amount-option.active {
            border-color: var(--primary);
            background: rgba(67, 97, 238, 0.05);
            color: var(--primary);
            transform: scale(1.02);
        }

        .pay-btn {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            padding: 16px;
            border-radius: 14px;
            font-weight: 700;
            color: white;
            transition: var(--transition);
        }
        
        .pay-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }

        .history-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .history-item:last-child { border-bottom: none; }

        /* --- Responsive Logic --- */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1.5rem; padding-top: 5rem; }
            .menu-toggle { display: flex; align-items: center; justify-content: center; }
            .sidebar-overlay.active { display: block; opacity: 1; }
        }
    </style>
</head>
<body>

<!-- Mobile Menu Button -->
<button class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<!-- Overlay -->
<div class="sidebar-overlay" onclick="toggleSidebar()" id="overlay"></div>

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
            <a href="../profile" class="nav-link"><i class="fas fa-user"></i> Profil</a>
            <a href="../wallet" class="nav-link active"><i class="fas fa-wallet"></i> Hamyon</a>
            <a href="../settings" class="nav-link"><i class="fas fa-cog"></i> Sozlamalar</a>
            <a href="../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        </div>
    </nav>

<main class="main-content">
    <div class="container-fluid p-0">
        <header class="mb-4">
            <h2 class="fw-bold">Mening Hamyonim</h2>
            <p class="text-muted">Balansni to'ldiring va testlarda ishtirok eting</p>
        </header>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="id-card">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <img src="<?= $avatar ?>" class="user-avatar" alt="User">
                        <div class="text-end">
                            <span class="badge bg-white text-dark rounded-pill px-3 py-2 shadow-sm">ID: <?= str_pad($user_id, 6, '0', STR_PAD_LEFT) ?></span>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <div class="small opacity-75 text-uppercase mb-1">Foydalanuvchi</div>
                        <h4 class="fw-bold"><?= htmlspecialchars($user_name) ?></h4>
                    </div>

                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <div class="small opacity-75 mb-1">Joriy balans</div>
                            <div class="display-6 fw-bold"><?= number_format($balance, 0, ',', ' ') ?> <small class="fs-6">UZS</small></div>
                        </div>
                        <i class="fas fa-wallet fa-3x opacity-25"></i>
                    </div>
                </div>

                <div class="glass-card">
                    <h5 class="fw-bold mb-4"><i class="fas fa-history me-2 text-primary"></i> To'lovlar tarixi</h5>
                    <?php if(empty($history)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-receipt fa-2x text-light mb-2"></i>
                            <p class="text-muted small mb-0">Hali to'lovlar amalga oshirilmagan</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($history as $h): ?>
                            <div class="history-item">
                                <div class="d-flex align-items-center">
                                    <div class="bg-success bg-opacity-10 text-success rounded-circle p-2 me-3" style="width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-plus small"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold small">+<?= number_format($h['amount'], 0, ',', ' ') ?> UZS</div>
                                        <div class="text-muted" style="font-size: 0.7rem;"><?= date('d.m.Y, H:i', strtotime($h['created_at'])) ?></div>
                                    </div>
                                </div>
                                <span class="badge bg-light text-dark small border">Click/Payme</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>


            <div class="col-lg-7">
                <div class="glass-card h-100">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                            <i class="fas fa-bolt text-primary fa-lg"></i>
                        </div>
                        <h4 class="fw-bold m-0">Avtomatik To'ldirish</h4>
                    </div>

                    <form action="../init_payment.php" method="POST">
                        <label class="form-label small fw-bold text-muted mb-3 text-uppercase">Summani tanlang</label>
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-sm-3">
                                <div class="amount-option" onclick="selectAmount(5000, this)">5 000</div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="amount-option" onclick="selectAmount(10000, this)">10 000</div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="amount-option" onclick="selectAmount(20000, this)">20 000</div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="amount-option" onclick="selectAmount(50000, this)">50 000</div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted text-uppercase">Ixtiyoriy summa (UZS)</label>
                            <div class="input-group input-group-lg">
                                <input type="number" name="amount" id="mainAmount" class="form-control border-end-0 bg-light" placeholder="Minimal: 1 000" min="1000" required>
                                <span class="input-group-text bg-light border-start-0 text-muted">UZS</span>
                            </div>
                        </div>

                        <button type="submit" class="pay-btn w-100 fs-5">
                            <i class="fas fa-external-link-alt me-2"></i> To'lovni boshlash
                        </button>
                    </form>

                    <div class="mt-5 pt-4 border-top text-center">
                        <div class="small text-muted mb-3">Quyidagi to'lov usullari mavjud:</div>
                        <div class="d-flex justify-content-center gap-4 opacity-50" style="filter: grayscale(1);">
                            <img height="22" alt="Payme">
                            <img style="filter: invert(1);" height="22" alt="Click">
                        </div>
                    </div>
                </div>
            </div>
        </div>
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

    function selectAmount(val, element) {
        document.getElementById('mainAmount').value = val;
        document.querySelectorAll('.amount-option').forEach(opt => opt.classList.remove('active'));
        element.classList.add('active');
    }

    document.getElementById('mainAmount').addEventListener('input', function() {
        document.querySelectorAll('.amount-option').forEach(opt => opt.classList.remove('active'));
    });
</script>

</body>
</html>