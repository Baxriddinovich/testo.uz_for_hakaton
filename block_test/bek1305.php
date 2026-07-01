<?php
ini_set('display_errors', 1); 
ini_set('display_startup_errors', 1);
error_reporting(1);

session_start();
require_once '../admin/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

 $user_id = $_SESSION['user_id'];
 $user_name = $_SESSION['user_name'] ?? 'Foydalanuvchi';

 $message = '';

// --- O'ZGARISH 1: Faqat "jarayonda" emas, balki barcha testlarni tekshirish ---
 $active_test = $pdo->prepare("
    SELECT id, holat FROM testlar 
    WHERE foydalanuvchi_id = ? 
    LIMIT 1
");
 $active_test->execute([$user_id]);
 $active_test_data = $active_test->fetch(PDO::FETCH_ASSOC);

if ($active_test_data) {
    if ($active_test_data['holat'] === 'jarayonda') {
        // Agar test davom etayotgan bo'lsa, test sahifasiga yo'naltirish
        header("Location: test.php");
        exit();
    } else {
        // Agar test tugagan yoki bekor qilingan bo'lsa, yangi test boshlashni taqiqlash
        $message = "Siz allaqachon blok testni ishlagansiz. Har bir foydalanuvchi faqat 1 marta blok test ishlashi mumkin.";
    }
}

// Fanlarni olish
 $asosiy_fanlar = $pdo->query("SELECT id, nomi FROM fanlar WHERE turi = 'asosiy' AND status = 1 ORDER BY nomi")->fetchAll(PDO::FETCH_ASSOC);
 $majburiy_fanlar = $pdo->query("SELECT id, nomi FROM fanlar WHERE turi = 'majburiy' AND status = 1 ORDER BY nomi")->fetchAll(PDO::FETCH_ASSOC);

// Test boshlash
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_test'])) {
    $birinchi_fan = intval($_POST['birinchi_fan'] ?? 0);
    $ikkinchi_fan = intval($_POST['ikkinchi_fan'] ?? 0);
    
    // --- O'ZGARISH 2: POST so'rovida yana bir bor tekshirish (xavfsizlik uchun) ---
    if ($active_test_data) {
        $message = "Siz allaqachon blok testni ishlagansiz. Qayta ishlash mumkin emas.";
    } elseif ($birinchi_fan === 0 || $ikkinchi_fan === 0) {
        $message = "Iltimos, ikkala fanni ham tanlang.";
    } elseif ($birinchi_fan === $ikkinchi_fan) {
        $message = "Ikkita har xil fan tanlashingiz kerak.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Test yaratish
            // --- O'ZGARISH 3: Vaqt aniq 180 daqiqa (3 soat) ---
            $create_test = $pdo->prepare("
                INSERT INTO testlar (foydalanuvchi_id, birinchi_fan_id, ikkinchi_fan_id, qolgan_vaqt)
                VALUES (?, ?, ?, 180)
            ");
            $create_test->execute([$user_id, $birinchi_fan, $ikkinchi_fan]);
            $test_id = $pdo->lastInsertId();
            
            // Majburiy fan ID lari
            $majburiy_ids = array_column($majburiy_fanlar, 'id');
            
            $all_questions = [];
            $tartib = 1;
            
            // Savollarni yig'ish funksiyasi
            $fetch_questions = function($fan_id, $limit) use ($pdo, &$all_questions, &$tartib) {
                $stmt = $pdo->prepare("SELECT id FROM savollar WHERE fan_id = ? AND status = 1 ORDER BY RAND() LIMIT $limit");
                $stmt->execute([$fan_id]);
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $qid) {
                    $all_questions[] = ['savol_id' => $qid, 'fan_id' => $fan_id, 'tartib' => $tartib++];
                }
            };
            
            // 1-fan (30 ta)
            $fetch_questions($birinchi_fan, 30);
            // 2-fan (30 ta)
            $fetch_questions($ikkinchi_fan, 30);
            // Majburiy fanlar (har biridan 10 ta)
            foreach ($majburiy_ids as $fan_id) {
                $fetch_questions($fan_id, 10);
            }
            
            // Aralashtirish
            shuffle($all_questions);
            
            // Saqlash
            $insert_question = $pdo->prepare("INSERT INTO test_savollari (test_id, savol_id, fan_id, tartib_raqam) VALUES (?, ?, ?, ?)");
            $tartib = 1;
            foreach ($all_questions as $q) {
                $insert_question->execute([$test_id, $q['savol_id'], $q['fan_id'], $tartib++]);
            }
            
            // Natijalar jadvaliga yozish
            $insert_result = $pdo->prepare("INSERT INTO test_natijalari (test_id, fan_id, umumiy_savollar) VALUES (?, ?, ?)");
            $insert_result->execute([$test_id, $birinchi_fan, 30]);
            $insert_result->execute([$test_id, $ikkinchi_fan, 30]);
            foreach ($majburiy_ids as $fan_id) {
                $insert_result->execute([$test_id, $fan_id, 10]);
            }
            
            $pdo->commit();
            
            header("Location: test.php");
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Tizimda vaqtinchalik xatolik yuz berdi. Iltimos qaytadan urinib ko'ring.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blok Test | Mock-exam.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee; --secondary: #7209b7; --success: #4cc9f0;
            --dark: #111827; --radius: 12px; --radius-lg: 20px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark); min-height: 100vh;
        }
        .sidebar {
            width: 280px; height: 100vh; position: fixed; top: 0; left: 0;
            background: linear-gradient(180deg, rgba(17, 24, 39, 0.98) 0%, rgba(31, 41, 55, 0.98) 100%);
            z-index: 1050; padding: 1.5rem; color: white; display: flex; flex-direction: column;
        }
        .brand {
            display: flex; align-items: center; gap: 12px; color: white;
            text-decoration: none; font-size: 1.5rem; font-weight: 800; margin-bottom: 2.5rem;
            padding-bottom: 1.5rem; border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .nav-link {
            display: flex; align-items: center; gap: 14px; padding: 0.9rem 1.25rem;
            color: rgba(255, 255, 255, 0.6); text-decoration: none; border-radius: 12px;
            margin-bottom: 0.5rem; transition: all 0.3s ease; font-weight: 500;
        }
        .nav-link:hover { background: rgba(255, 255, 255, 0.08); color: white; }
        .nav-link.active { background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%); color: white; }
        .main-content { margin-left: 280px; padding: 2rem; }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: var(--radius-lg); padding: 3rem; color: white; margin-bottom: 2rem;
        }
        .selection-card {
            background: white; border-radius: var(--radius-lg); padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }
        .fan-select {
            width: 100%; padding: 1rem 1.25rem; border: 2px solid #e5e7eb;
            border-radius: var(--radius); font-size: 1rem; font-weight: 500;
            background: white; cursor: pointer; transition: all 0.3s;
        }
        .fan-select:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1); }
        .btn-start {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white; border: none; padding: 1rem 3rem; font-size: 1.1rem;
            font-weight: 700; border-radius: 50px; cursor: pointer; transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(67, 97, 238, 0.3);
        }
        .btn-start:hover { transform: translateY(-3px); box-shadow: 0 8px 30px rgba(67, 97, 238, 0.4); }
        
        .majburiy-section {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: var(--radius); padding: 1.5rem; margin-top: 1.5rem;
        }
        .majburiy-badge {
            display: inline-flex; align-items: center; gap: 6px; background: white;
            padding: 8px 16px; border-radius: 50px; font-size: 0.9rem;
            font-weight: 600; color: #92400e; margin: 4px;
        }
        
        @media (max-width: 992px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <nav class="sidebar">
        <div class="brand"><i class="fas fa-graduation-cap"></i> Mock-exam.uz</div>
        <div class="nav flex-column">
            <a href="../dashboard" class="nav-link"><i class="fas fa-home"></i> Bosh sahifa</a>
            <a href="index.php" class="nav-link active"><i class="fas fa-layer-group"></i> Blok test</a>
            <a href="../tests" class="nav-link"><i class="fas fa-file-alt"></i> Testlar</a>
            <a href="../profile" class="nav-link"><i class="fas fa-user"></i> Profil</a>
            <a href="../logout.php" class="nav-link text-danger mt-auto"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="container-fluid" style="max-width: 1000px;">
            
            <!-- Hero -->
            <div class="hero-section">
                <h1><i class="fas fa-layer-group me-3"></i>Blok Test</h1>
                <p class="mb-0">DTM standartlariga moslashtirilgan 90 ta savoldan iborat blok test. 2 ta asosiy fan va 3 ta majburiy fan.</p>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="selection-card">
                <h3 class="mb-4"><i class="fas fa-hand-pointer me-2 text-primary"></i>Fanlarni tanlang</h3>
                
                <form method="POST">
                    <div class="row g-4">
                        <!-- 1-Fan -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">1. Asosiy fan (3.1 ball)</label>
                            <select name="birinchi_fan" class="fan-select" required>
                                <option value="">Tanlang...</option>
                                <?php foreach ($asosiy_fanlar as $fan): ?>
                                    <option value="<?= $fan['id'] ?>"><?= htmlspecialchars($fan['nomi']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- 2-Fan -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">2. Asosiy fan (2.1 ball)</label>
                            <select name="ikkinchi_fan" class="fan-select" required>
                                <option value="">Tanlang...</option>
                                <?php foreach ($asosiy_fanlar as $fan): ?>
                                    <option value="<?= $fan['id'] ?>"><?= htmlspecialchars($fan['nomi']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Majburiy -->
                    <div class="majburiy-section">
                        <h5 class="text-warning mb-2"><i class="fas fa-lock me-2"></i>Majburiy fanlar (Avtomatik qo'shiladi)</h5>
                        <div>
                            <?php foreach ($majburiy_fanlar as $mf): ?>
                                <span class="majburiy-badge"><i class="fas fa-book"></i> <?= htmlspecialchars($mf['nomi']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="row text-center mt-4 mb-4">
                        <div class="col-4"><h2 class="mb-0 text-primary">90</h2><small class="text-muted">Savollar</small></div>
                        <div class="col-4"><h2 class="mb-0 text-primary">180</h2><small class="text-muted">Daqiqa</small></div>
                        <div class="col-4"><h2 class="mb-0 text-primary">189</h2><small class="text-muted">Max Ball</small></div>
                    </div>

                    <div class="text-center">
                        <button type="submit" name="start_test" class="btn-start" onclick="return confirm('Testni boshlashga tayyormisiz?')">
                            <i class="fas fa-play me-2"></i>Testni Boshlash
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>