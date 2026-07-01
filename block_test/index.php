<?php
// Sessiya va Bazaga ulanish
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config/db.php';

// Foydalanuvchi login qilmagan bo'lsa, login sahifasiga yo'naltirish
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

 $user_id = (int) $_SESSION['user_id'];
 $user = [];

// Foydalanuvchi ma'lumotlarini olish (Sidebar uchun)
 $sql_user = "SELECT * FROM users WHERE id = $user_id";
 $result_user = $conn->query($sql_user);

if ($result_user && $result_user->num_rows > 0) {
    $user = $result_user->fetch_assoc();
    $balance = $user['balance'] ?? 0;
    $user_name = $user['name'] ?? 'Foydalanuvchi';
} else {
    session_destroy();
    header("Location: ../index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blok Test | Testo.uz</title>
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
            --radius: 16px;
            --transition: all 0.3s ease;
            --glass-bg: rgba(255, 255, 255, 0.85);
            --glass-border: rgba(255, 255, 255, 0.3);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* --- Sidebar Styles (Dashboarddan olingan) --- */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            top: 0; left: 0;
            background: linear-gradient(180deg, rgba(17, 24, 39, 0.98) 0%, rgba(31, 41, 55, 0.98) 100%);
            backdrop-filter: blur(12px);
            z-index: 1050;
            padding: 1.5rem;
            color: white;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex; flex-direction: column;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .brand {
            display: flex; align-items: center; gap: 12px;
            color: white; text-decoration: none;
            font-size: 1.5rem; font-weight: 800;
            margin-bottom: 2.5rem; padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .nav-link {
            display: flex; align-items: center; gap: 14px;
            padding: 0.9rem 1.25rem;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none; border-radius: 12px;
            margin-bottom: 0.5rem; transition: var(--transition);
            font-weight: 500;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(255, 255, 255, 0.08); color: white;
            transform: translateX(5px);
        }
        
        .nav-link.active {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        /* --- Mobile Responsive --- */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1rem; padding-top: 5rem; }
            .menu-toggle { display: flex; }
        }

        .menu-toggle {
            display: none; position: fixed; top: 20px; left: 20px; z-index: 1100;
            background: white; color: var(--dark); border: none;
            width: 45px; height: 45px; border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); cursor: pointer;
        }

        /* --- Glass Cards --- */
        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        /* --- Step Indicator --- */
        .steps-wrapper {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin-bottom: 3rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .steps-wrapper::before {
            content: ''; position: absolute; top: 25px; left: 0; right: 0;
            height: 3px; background: #e0e0e0; z-index: 0;
        }

        .step-item {
            position: relative; z-index: 1;
            text-align: center; display: flex; flex-direction: column; align-items: center;
            width: 100px;
        }

        .step-circle {
            width: 50px; height: 50px;
            border-radius: 50%;
            background: white;
            border: 3px solid #e0e0e0;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; color: #999;
            transition: var(--transition);
            margin-bottom: 0.5rem;
        }

        .step-item.active .step-circle {
            border-color: var(--primary);
            background: var(--primary);
            color: white;
            box-shadow: 0 0 15px rgba(67, 97, 238, 0.4);
        }

        .step-item.completed .step-circle {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        .step-text {
            font-size: 0.85rem; font-weight: 600; color: #888;
        }
        .step-item.active .step-text { color: var(--primary); }

        /* --- Mandatory Subjects --- */
        .mandatory-item {
            background: rgba(255,255,255,0.5);
            border: 1px solid rgba(0,0,0,0.05);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 15px;
            opacity: 0.8;
            cursor: not-allowed;
            transition: var(--transition);
        }
        .mandatory-item:hover { opacity: 1; background: white; }
        
        .mandatory-icon {
            width: 40px; height: 40px;
            background: #e9ecef;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: #6c757d;
        }

        .badge-mandatory {
            background: #e9ecef; color: #6c757d;
            font-size: 0.75rem; padding: 4px 8px; border-radius: 6px;
            margin-left: auto;
        }

        /* --- Select Inputs --- */
        .custom-select-wrapper {
            position: relative;
        }
        .form-select-custom {
            width: 100%;
            padding: 1rem 1.2rem;
            font-size: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            background: white;
            color: var(--dark);
            font-weight: 500;
            appearance: none; /* Default arrowni olib tashlash */
            cursor: pointer;
            transition: var(--transition);
        }
        .form-select-custom:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }
        .select-arrow {
            position: absolute;
            right: 20px; top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: var(--primary);
        }

        /* --- Direction Card --- */
        .direction-card {
            background: linear-gradient(135deg, #ffffff 0%, #f0f4ff 100%);
            border: 1px solid rgba(67, 97, 238, 0.2);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            margin-top: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: var(--transition);
        }
        .direction-card.active {
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(67, 97, 238, 0.15);
            transform: translateY(-5px);
        }
        .direction-icon-large {
            font-size: 3rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }

        /* --- Start Button --- */
        .btn-start {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 1rem 3rem;
            font-size: 1.2rem;
            font-weight: 700;
            border: none;
            border-radius: 50px;
            box-shadow: 0 5px 20px rgba(67, 97, 238, 0.4);
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        
        .btn-start::before {
            content: ''; position: absolute; top: 0; left: 0; width: 0%; height: 100%;
            background: linear-gradient(90deg, var(--secondary), var(--primary));
            transition: width 0.4s ease; z-index: -1;
        }
        
        .btn-start:hover::before { width: 100%; }
        .btn-start:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.6);
            color: white;
        }
        
        .btn-start:disabled {
            background: #ccc;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }

        /* --- Stats Grid --- */
        .stat-box {
            text-align: center;
            padding: 1.5rem;
            background: rgba(255,255,255,0.6);
            border-radius: 16px;
        }
        .stat-val { font-size: 1.8rem; font-weight: 800; color: var(--primary); }
        .stat-label { font-size: 0.9rem; color: #666; font-weight: 500; }

        /* --- Animation --- */
        .fade-in-up { animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; transform: translateY(20px); }
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        @keyframes fadeInUp {
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>

<body>
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar (Bir xil) -->
    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <i class="fas fa-graduation-cap"></i>
            <span>Testo.uz</span>
        </div>
        <div class="nav flex-column">
            <a href="../dashboard" class="nav-link"><i class="fas fa-home"></i> Bosh sahifa</a>
            <a href="../block_test" class="nav-link active"><i class="fas fa-layer-group"></i> Blok test</a>
            <a href="../tests" class="nav-link"><i class="fas fa-file-alt"></i> Testlar</a>
            <a href="../profile" class="nav-link"><i class="fas fa-user"></i> Profil</a>
            <a href="../wallet" class="nav-link"><i class="fas fa-wallet"></i> Hamyon</a>
            <a href="../settings" class="nav-link"><i class="fas fa-cog"></i> Sozlamalar</a>
            <a href="../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="text-center mb-5 fade-in-up">
            <div class="d-inline-block p-3 rounded-circle bg-white shadow-sm mb-3">
                <i class="fas fa-book-reader fa-2x text-primary"></i>
            </div>
            <h1 class="fw-bold display-6 mb-2">📚 Blok Test</h1>
            <p class="text-muted lead">Yo'nalishingizga mos fanlarni tanlang va testni boshlang</p>
        </div>

        <!-- Steps -->
        <div class="steps-wrapper fade-in-up delay-1">
            <div class="step-item active" id="step1">
                <div class="step-circle">1</div>
                <div class="step-text">Fan tanlash</div>
            </div>
            <div class="step-item" id="step2">
                <div class="step-circle">2</div>
                <div class="step-text">Tasdiqlash</div>
            </div>
            <div class="step-item" id="step3">
                <div class="step-circle">3</div>
                <div class="step-text">Test boshlash</div>
            </div>
        </div>

        <div class="row g-4 justify-content-center fade-in-up delay-2">
            <!-- Left Column: Selection -->
            <div class="col-lg-5">
                
                <!-- Mandatory Subjects -->
                <div class="glass-card p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center">
                        <i class="fas fa-lock text-muted me-2"></i> Majburiy fanlar
                    </h5>
                    <div class="d-flex flex-column gap-2">
                        <div class="mandatory-item">
                            <div class="mandatory-icon"><i class="fas fa-book-open"></i></div>
                            <div>
                                <div class="fw-bold">Ona tili va adabiyot</div>
                                <div class="small text-muted">Block I</div>
                            </div>
                            <span class="badge badge-mandatory">Avtomatik</span>
                        </div>
                        <div class="mandatory-item">
                            <div class="mandatory-icon"><i class="fas fa-calculator"></i></div>
                            <div>
                                <div class="fw-bold">Matematika</div>
                                <div class="small text-muted">Block II</div>
                            </div>
                            <span class="badge badge-mandatory">Avtomatik</span>
                        </div>
                        <div class="mandatory-item">
                            <div class="mandatory-icon"><i class="fas fa-landmark"></i></div>
                            <div>
                                <div class="fw-bold">O'zbekiston tarixi</div>
                                <div class="small text-muted">Block III</div>
                            </div>
                            <span class="badge badge-mandatory">Avtomatik</span>
                        </div>
                    </div>
                </div>

                <!-- Elective Subjects -->
                <div class="glass-card p-4">
                    <h5 class="fw-bold mb-4 text-primary">🎓 Asosiy fan tanlash</h5>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">1-Fan (Asosiy)</label>
                        <div class="custom-select-wrapper">
                            <select id="subject1" class="form-select-custom" onchange="updatePrediction()">
                                <option value="" disabled selected>Tanlang...</option>
                                <option value="matematika">Matematika</option>
                                <option value="fizika">Fizika</option>
                                <option value="kimyo">Kimyo</option>
                                <option value="biologiya">Biologiya</option>
                                <option value="geografiya">Geografiya</option>
                                <option value="tarix">Tarix</option>
                                <option value="ingliz_tili">Ingliz tili</option>
                                <option value="informatika">Informatika</option>
                                <option value="huquq">Huquq</option>
                            </select>
                            <i class="fas fa-chevron-down select-arrow"></i>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">2-Fan (Qo'shimcha)</label>
                        <div class="custom-select-wrapper">
                            <select id="subject2" class="form-select-custom" onchange="updatePrediction()">
                                <option value="" disabled selected>Tanlang...</option>
                                <option value="matematika">Matematika</option>
                                <option value="fizika">Fizika</option>
                                <option value="kimyo">Kimyo</option>
                                <option value="biologiya">Biologiya</option>
                                <option value="geografiya">Geografiya</option>
                                <option value="tarix">Tarix</option>
                                <option value="ingliz_tili">Ingliz tili</option>
                                <option value="informatika">Informatika</option>
                                <option value="huquq">Huquq</option>
                            </select>
                            <i class="fas fa-chevron-down select-arrow"></i>
                        </div>
                    </div>
                    
                    <div id="selection-warning" class="text-danger small mt-2" style="display:none;">
                        <i class="fas fa-exclamation-circle me-1"></i> Ikkala fan bir xil bo'lmasligi kerak!
                    </div>
                </div>
            </div>

            <!-- Right Column: Prediction & Stats -->
            <div class="col-lg-5">
                
                <!-- Direction Prediction Card -->
                <div class="direction-card" id="direction-card">
                    <div class="mb-2 small fw-bold text-muted text-uppercase tracking-wider">Tavsiya etilgan yo'nalish</div>
                    <i class="fas fa-compass direction-icon-large" id="direction-icon"></i>
                    <h3 class="fw-bold mb-3" id="direction-name">Fanlarni tanlang</h3>
                    
                    <div class="row g-3 text-start mt-2" id="direction-details" style="opacity: 0.5;">
                        <div class="col-6">
                            <div class="small text-muted">Qabul ballari</div>
                            <div class="fw-bold" id="direction-score">-</div>
                        </div>
                        <div class="col-6">
                            <div class="small text-muted">Grant o'rinlari</div>
                            <div class="fw-bold text-success" id="direction-grant">-</div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted">Kontrakt o'rinlari</div>
                            <div class="fw-bold" id="direction-contract">-</div>
                        </div>
                    </div>
                </div>

                <!-- Test Info Grid -->
                <div class="row g-3 mt-4">
                    <div class="col-4">
                        <div class="stat-box h-100">
                            <div class="stat-val">90</div>
                            <div class="stat-label">Savollar</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-box h-100">
                            <div class="stat-val">180</div>
                            <div class="stat-label">Daqiqa</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-box h-100">
                            <div class="stat-val">189</div>
                            <div class="stat-label">Ball</div>
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-light mt-4 mb-0 border-0 d-flex align-items-center shadow-sm">
                    <i class="fas fa-info-circle text-primary me-3 fs-4"></i>
                    <div class="small text-muted">
                        Test turi: <strong>DTM Blok Test</strong> <br>
                        Bloklar 1, 2 va 3 majburiy hisoblanadi.
                    </div>
                </div>

            </div>
        </div>

        <!-- Start Button Section -->
        <div class="text-center mt-5 mb-5 fade-in-up delay-3">
            <button id="startBtn" class="btn-start" onclick="startTest()" disabled>
                <i class="fas fa-rocket me-2"></i> Testni boshlash
            </button>
            <p class="text-muted small mt-3">Testni boshlash uchun ikkala asosiy fanni ham tanlang</p>
        </div>

    </main>

    <!-- Toast Notification -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header bg-primary text-white">
                <strong class="me-auto">Xabardorlik</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body" id="toastMessage">
                Xatolik yuz berdi.
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // Yo'nalishlar ma'lumotlari
        const directions = {
            'matematika-fizika': {
                name: 'Muhandislik va Texnologiya',
                icon: 'fa-cogs',
                score: '156.3',
                grant: '1450',
                contract: '3100'
            },
            'matematika-informatika': {
                name: 'IT va Xalqaro Munosabatlar',
                icon: 'fa-laptop-code',
                score: '168.5',
                grant: '800',
                contract: '4500'
            },
            'biologiya-kimyo': {
                name: 'Tibbiyot va Farmatsevtika',
                icon: 'fa-user-md',
                score: '189.1',
                grant: '920',
                contract: '6800'
            },
            'biologiya-geografiya': {
                name: 'Qishloq va Suv xo\'jaligi',
                icon: 'fa-leaf',
                score: '140.2',
                grant: '2100',
                contract: '2200'
            },
            'tarix-huquq': {
                name: 'Yuridik va Ijtimoiy fanlar',
                icon: 'fa-balance-scale',
                score: '155.8',
                grant: '1100',
                contract: '2900'
            },
            'tarix-ingliz_tili': {
                name: 'Filologiya va Chet tillari',
                icon: 'fa-language',
                score: '148.4',
                grant: '950',
                contract: '2500'
            },
            'ingliz_tili-kimyo': { 
                name: 'Pedagogika (Chet tili)',
                icon: 'fa-chalkboard-teacher',
                score: '140.1',
                grant: '1500',
                contract: '2300'
            },
            'default': {
                name: 'Boshqa yo\'nalishlar',
                icon: 'fa-graduation-cap',
                score: '-',
                grant: '-',
                contract: '-'
            }
        };

        function updatePrediction() {
            const s1 = document.getElementById('subject1').value;
            const s2 = document.getElementById('subject2').value;
            const warning = document.getElementById('selection-warning');
            const startBtn = document.getElementById('startBtn');
            const card = document.getElementById('direction-card');

            // Bir xil fan tanlashni oldini olish
            if (s1 !== '' && s2 !== '' && s1 === s2) {
                warning.style.display = 'block';
                startBtn.disabled = true;
                card.classList.remove('active');
                return;
            } else {
                warning.style.display = 'none';
            }

            // Tanlov to'liq bo'lsa
            if (s1 !== '' && s2 !== '') {
                startBtn.disabled = false;
                card.classList.add('active');
                
                // Kalitni yaratish (alfavit tartibi)
                const key = [s1, s2].sort().join('-');
                const data = directions[key] || directions['default'];

                // UI yangilash
                document.getElementById('direction-name').innerText = data.name;
                document.getElementById('direction-icon').className = `fas ${data.icon} direction-icon-large`;
                document.getElementById('direction-score').innerText = data.score;
                document.getElementById('direction-grant').innerText = data.grant;
                document.getElementById('direction-contract').innerText = data.contract;
                document.getElementById('direction-details').style.opacity = '1';

                // Step 2 ni faollashtirish
                document.getElementById('step2').classList.add('active');
                document.getElementById('step1').classList.add('completed');

            } else {
                startBtn.disabled = true;
                card.classList.remove('active');
                document.getElementById('direction-name').innerText = "Fanlarni tanlang";
                document.getElementById('direction-icon').className = "fas fa-compass direction-icon-large";
                document.getElementById('direction-details').style.opacity = '0.5';
                
                document.getElementById('step2').classList.remove('active');
                document.getElementById('step1').classList.remove('completed');
            }
        }

        function startTest() {
            const s1 = document.getElementById('subject1').value;
            const s2 = document.getElementById('subject2').value;

            if (s1 && s2 && s1 !== s2) {
                // Toast xabari
                const toastEl = document.getElementById('liveToast');
                const toastBody = document.getElementById('toastMessage');
                const toast = new bootstrap.Toast(toastEl);
                
                toastBody.innerHTML = `<i class="fas fa-spinner fa-spin me-2"></i> Test yuklanmoqda... <br> <small>Fanlar: ${getSubjectName(s1)}, ${getSubjectName(s2)}</small>`;
                toast.show();

                // Step 3 ni faollashtirish
                document.getElementById('step2').classList.add('completed');
                document.getElementById('step3').classList.add('active');

                // Simulyatsiya: 2 soniyadan keyin test sahifasiga o'tish
                setTimeout(() => {
                    // window.location.href = 'exam_page.php'; // Haqiqiy test sahifasi
                    console.log("Test started with subjects: " + s1 + ", " + s2);
                    toastBody.innerHTML = `Test boshlandi!`;
                }, 2000);
            }
        }

        function getSubjectName(val) {
            const select = document.getElementById('subject1');
            for (let i = 0; i < select.options.length; i++) {
                if (select.options[i].value === val) return select.options[i].text;
            }
            return val;
        }

        // Sahifa yuklanganda animatsiyalar uchun classlar qo'shiladi (HTMLda bor)
    </script>
</body>
</html>