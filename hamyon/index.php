<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/db.php'; 

// 1. Auth tekshiruvi
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

 $user_id = (int) $_SESSION['user_id'];

// 2. Foydalanuvchi balansini olish (Yangilanishini ta'minlash uchun qayta so'raymiz)
 $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
 $stmt->bind_param("i", $user_id);
 $stmt->execute();
 $user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Foydalanuvchi topilmadi!");
}

// 3. Tranzaksiya tarixini olish
// Faraz qilamizki, 'transactions' jadvali bor: id, user_id, amount, type ('in', 'out'), description, status, created_at
 $stmt_trans = $conn->prepare("
    SELECT * FROM transactions 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 20
");
 $stmt_trans->bind_param("i", $user_id);
 $stmt_trans->execute();
 $transactions = $stmt_trans->get_result()->fetch_all(MYSQLI_ASSOC);

// 4. Kiritilgan va chiqarilgan pulning jami yig'indisi
 $stmt_totals = $conn->prepare("
    SELECT 
        SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END) as total_in,
        SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END) as total_out
    FROM transactions 
    WHERE user_id = ? AND status = 'success'
");
 $stmt_totals->bind_param("i", $user_id);
 $stmt_totals->execute();
 $totals = $stmt_totals->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hamyon | Mock-exam.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4361ee;
            --dark: #111827;
            --light: #f4f7fe;
            --text-main: #2b3674;
            --text-muted: #a3aed0;
            --sidebar-width: 280px;
            --card-shadow: 0 20px 27px 0 rgba(0,0,0,0.05);
        }

        body.dark-mode {
            --light: #0b1437;
            --text-main: #ffffff;
            --text-muted: #94a3b8;
            --card-shadow: 0 20px 27px 0 rgba(0,0,0,0.3);
        }
        
        body { font-family: 'Inter', sans-serif; background-color: var(--light); color: var(--text-main); transition: all 0.3s ease; }
        
        /* Sidebar (Profile bilan bir xil) */
        .sidebar {
            width: var(--sidebar-width); height: 100vh; position: fixed; left: 0; top: 0;
            background: var(--dark); color: #fff; padding: 1.5rem; z-index: 1000;
            transition: transform 0.3s ease-in-out;
        }
        .sidebar .nav-link { color: rgba(255,255,255,0.7); padding: 12px 15px; border-radius: 8px; margin-bottom: 8px; text-decoration: none; transition: 0.2s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(67, 97, 238, 0.3); }

        .main-content { margin-left: var(--sidebar-width); padding: 2rem; transition: margin-left 0.3s; }
        
        /* Cards */
        .stats-card { background: #fff; border-radius: 20px; padding: 1.5rem; box-shadow: var(--card-shadow); border: none; height: 100%; position: relative; overflow: hidden; }
        body.dark-mode .stats-card { background: #111c44; color: #fff; }
        body.dark-mode .table { color: #fff; border-color: #2d3b5e !important; }
        body.dark-mode .text-muted { color: #a3aed0 !important; }

        /* Credit Card Style */
        .credit-card {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            color: white;
            border-radius: 20px;
            padding: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(17, 153, 142, 0.4);
        }
        .credit-card::before {
            content: ''; position: absolute; top: -50px; right: -50px; width: 200px; height: 200px;
            background: rgba(255,255,255,0.1); border-radius: 50%;
        }
        .chip { width: 40px; height: 30px; background: #ffd700; border-radius: 5px; margin-bottom: 20px; border: 1px solid #ccac00; position: relative; }
        .chip::after { content: ''; position: absolute; top: 50%; left: 0; width: 100%; height: 1px; background: #ccac00; }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .mobile-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; }
            .mobile-overlay.active { display: block; }
        }
        
        .amount-plus { color: #00b894; }
        .amount-minus { color: #d63031; }
    </style>
</head>
<body>

    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h4 class="fw-bold m-0"><i class="fas fa-graduation-cap text-primary me-2"></i> Mock-exam</h4>
            <button class="btn btn-sm btn-outline-light d-lg-none" onclick="toggleSidebar()"><i class="fas fa-times"></i></button>
        </div>
        
        <div class="nav flex-column">
            <a href="../dashboard" class="nav-link"><i class="fas fa-home me-2" style="width:20px"></i> Bosh sahifa</a>
            <a href="../tests" class="nav-link"><i class="fas fa-file-alt me-2" style="width:20px"></i> Testlar</a>
            <a href="profile.php" class="nav-link"><i class="fas fa-user me-2" style="width:20px"></i> Profil</a>
            <a href="#" class="nav-link active"><i class="fas fa-wallet me-2" style="width:20px"></i> Hamyon</a>
            <a href="../settings" class="nav-link"><i class="fas fa-cog me-2" style="width:20px"></i> Sozlamalar</a>
            <a href="../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt me-2" style="width:20px"></i> Chiqish</a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold m-0">Mening hamyonim</h3>
            <button class="btn btn-outline-secondary rounded-pill px-3 d-none d-lg-block" onclick="toggleDarkMode()">
                <i class="fas fa-moon me-2"></i> Rejim
            </button>
            <button class="btn btn-dark rounded-circle d-lg-none" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        </div>

        <div class="row g-4">
            <!-- Balance Card -->
            <div class="col-lg-4 col-md-12">
                <div class="credit-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="chip"></div>
                            <i class="fab fa-cc-visa fa-2x opacity-50"></i>
                        </div>
                        <p class="text-white-50 small mb-0 mt-4">Joriy balans</p>
                        <h1 class="fw-bold mt-1"><?= number_format($user['balance'], 0, '.', ' ') ?> <span class="fs-4">UZS</span></h1>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between small mb-3 text-white-50">
                            <span>Kirim: <?= number_format($totals['total_in'] ?? 0, 0, '.', ' ') ?></span>
                            <span>Chiqim: <?= number_format($totals['total_out'] ?? 0, 0, '.', ' ') ?></span>
                        </div>
                        <button class="btn btn-light text-success fw-bold w-100 rounded-pill py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#topupModal">
                            <i class="fas fa-plus-circle me-2"></i> Hisobni to'ldirish
                        </button>
                    </div>
                </div>
            </div>

            <!-- Transactions Table -->
            <div class="col-lg-8 col-md-12">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold m-0">Hisob harakatlari</h5>
                        <button class="btn btn-sm btn-outline-primary rounded-pill">Barchasini ko'rish</button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Sana</th>
                                    <th>Tavsif</th>
                                    <th>Summa</th>
                                    <th>Holat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($transactions)): ?>
                                    <tr><td colspan="4" class="text-center py-5 text-muted">Tranzaksiya tarixi bo'sh</td></tr>
                                <?php endif; ?>

                                <?php foreach($transactions as $t): 
                                    $isPlus = $t['type'] == 'in';
                                    $amountClass = $isPlus ? 'amount-plus' : 'amount-minus';
                                    $sign = $isPlus ? '+' : '-';
                                    $statusBadge = $t['status'] == 'success' 
                                        ? '<span class="badge bg-success bg-opacity-10 text-success">Muvaffaqiyatli</span>' 
                                        : '<span class="badge bg-warning bg-opacity-10 text-warning">Kutilmoqda</span>';
                                ?>
                                <tr>
                                    <td>
                                        <div class="small fw-bold"><?= date('d.m.Y', strtotime($t['created_at'])) ?></div>
                                        <div class="text-muted small"><?= date('H:i', strtotime($t['created_at'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle bg-light p-2 me-3 d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                                                <i class="fas <?= $isPlus ? 'fa-arrow-down text-success' : 'fa-shopping-bag text-danger' ?> small"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?= htmlspecialchars($t['description']) ?></div>
                                                <div class="text-muted small" style="font-size: 0.75rem">ID: #<?= $t['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fw-bold <?= $amountClass ?>"><?= $sign ?> <?= number_format($t['amount'], 0, '.', ' ') ?> UZS</td>
                                    <td><?= $statusBadge ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- To'ldirish Modal Oynasi -->
    <div class="modal fade" id="topupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">To'lov tizimini tanlang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-4">Pul tushirish uchun quyidagi tizimlardan birini tanlang. Minimal miqdor: 10 000 so'm.</p>
                    
                    <div class="d-grid gap-3">
                        <a href="#" class="btn btn-outline-dark py-3 d-flex align-items-center justify-content-between rounded-3">
                            <div class="d-flex align-items-center">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/8/86/Payme.uz_logo.svg/1200px-Payme.uz_logo.svg.png" style="height: 30px;" class="me-3" alt="Payme">
                                <span class="fw-bold">Payme</span>
                            </div>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </a>
                        
                        <a href="#" class="btn btn-outline-dark py-3 d-flex align-items-center justify-content-between rounded-3">
                            <div class="d-flex align-items-center">
                                <img src="https://click.uz/assets/images/logo.svg" style="height: 30px;" class="me-3" alt="Click">
                                <span class="fw-bold">Click</span>
                            </div>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </a>

                        <a href="#" class="btn btn-outline-dark py-3 d-flex align-items-center justify-content-between rounded-3">
                            <div class="d-flex align-items-center">
                                <img src="https://uzum.uz/uz/img/logo.svg" style="height: 30px;" class="me-3" alt="Uzum">
                                <span class="fw-bold">Uzum Bank</span>
                            </div>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JS Bootstrap Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // 1. Sidebar Toggle (Profile bilan bir xil)
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
            document.getElementById('mobileOverlay').classList.toggle('active');
        }

        // 2. Dark Mode
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }

        // Saqlangan mavzuni yuklash
        if(localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }
    </script>
</body>
</html>