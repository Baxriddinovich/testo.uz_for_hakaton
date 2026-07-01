<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
// VAQT ZONASINI O'RNIYAMIZ (Server sozlamalariga bog'liq)
date_default_timezone_set('Asia/Tashkent'); 

include 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}   

 $user_id = $_SESSION['user_id'];

// Test kodini olish
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['test_code'])) {
    $code = trim($_POST['test_code']);
    $_SESSION['current_test_code'] = $code;
} elseif (isset($_SESSION['current_test_code'])) {
    $code = $_SESSION['current_test_code'];
} else {
    header("Location: dashboard.php");
    exit;
}

// --- SO'ROV: created_by ni ham olamiz ---
 $stmt = $conn->prepare("SELECT id, title, duration, start_time, end_time, created_by FROM tests WHERE test_code = ?");
 $stmt->bind_param("s", $code);
 $stmt->execute();
 $res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo "<script>alert('Bunday test kodi topilmadi!'); window.location='../dashboard';</script>";
    exit;
}

 $test = $res->fetch_assoc();
 $test_id = $test['id'];
 $test_title = $test['title'];
 $duration_minutes = $test['duration'];
 $start_time_db = $test['start_time'];
 $end_time_db = $test['end_time'];
 $test_creator_id = $test['created_by'];

// --- VAQTNI TEKSHIRISH (PHP) ---
 $current_time = time();

// Agar foydalanuvchi testni yaratgan odam bo'lsa, vaqt cheklovisiz kirishi mumkin
 $is_creator = ($user_id == $test_creator_id);

// 1. Boshlanish vaqtini tekshirish (Faqat yaratuvchi bo'lmaganlar uchun)
if (!empty($start_time_db) && !$is_creator) {
    $start_ts = strtotime($start_time_db);
    if ($current_time < $start_ts) {
        $diff = $start_ts - $current_time;
        $minutes_left = ceil($diff / 60);
        echo "<script>
            alert('Test hali boshlanmadi!\\nQolgan vaqt: " . $minutes_left . " daqiqa.\\nBoshlanish vaqti: " . date('d.m.Y H:i', $start_ts) . "'); 
            window.location='dashboard.php';
        </script>";
        exit;
    }
}

// 2. Tugash vaqtini tekshirish
if (!empty($end_time_db)) {
    $end_ts = strtotime($end_time_db);
    if ($current_time > $end_ts) {
        echo "<script>
            alert('Test vaqti tugadi. Test allaqachon yakunlangan.'); 
            window.location='dashboard.php';
        </script>";
        exit;
    }
}

 $stmt->close();

// --- Qayta o'tish (Practice Mode) tekshiruvi ---
 $is_practice_mode = false;
 $stmt = $conn->prepare("SELECT id FROM results WHERE user_id = ? AND test_id = ?");
 $stmt->bind_param("ii", $user_id, $test_id);
 $stmt->execute();
 $stmt->store_result();
if ($stmt->num_rows > 0) {
    $is_practice_mode = true;
}
 $stmt->close();

 $remaining_seconds = $duration_minutes * 60;

// --- Timer va Sessiyalar ---
if (!$is_practice_mode) {
    $stmt = $conn->prepare("SELECT started_at FROM active_sessions WHERE user_id = ? AND test_id = ?");
    $stmt->bind_param("ii", $user_id, $test_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $start_time_session = strtotime($row['started_at']);
        $elapsed = $current_time - $start_time_session;
        
        $remaining_by_duration = max(0, ($duration_minutes * 60) - $elapsed);
        $remaining_seconds = $remaining_by_duration;
        
        if (!empty($end_time_db)) {
            $end_ts = strtotime($end_time_db);
            $remaining_until_deadline = $end_ts - $current_time;
            if ($remaining_until_deadline < $remaining_seconds) {
                $remaining_seconds = max(0, $remaining_until_deadline);
            }
        }

        if ($remaining_seconds <= 0) {
            $del = $conn->prepare("DELETE FROM active_sessions WHERE user_id = ? AND test_id = ?");
            $del->bind_param("ii", $user_id, $test_id);
            $del->execute();
            header("Location: check_result.php?time_up=1&test_id=$test_id");
            exit;
        }
        
        $upd = $conn->prepare("UPDATE active_sessions SET last_activity = NOW() WHERE user_id = ? AND test_id = ?");
        $upd->bind_param("ii", $user_id, $test_id);
        $upd->execute();
    } else {
        $now = date('Y-m-d H:i:s');
        $ins = $conn->prepare("INSERT INTO active_sessions (user_id, test_id, started_at, last_activity) VALUES (?, ?, ?, ?)");
        $ins->bind_param("iiss", $user_id, $test_id, $now, $now);
        $ins->execute();

        $remaining_seconds = $duration_minutes * 60;
        
        if (!empty($end_time_db)) {
            $end_ts = strtotime($end_time_db);
            $remaining_until_deadline = $end_ts - $current_time;
            if ($remaining_until_deadline < $remaining_seconds) {
                $remaining_seconds = max(0, $remaining_until_deadline);
            }
        }
    }
    $stmt->close();
}

// Savollarni olish (ID tartibida)
 $questions_query = "SELECT id, question_text, image_path, option_a, option_b, option_c, option_d 
                   FROM questions WHERE test_id = ? ORDER BY id ASC";
 $stmt = $conn->prepare($questions_query);
 $stmt->bind_param("i", $test_id);
 $stmt->execute();
 $questions_result = $stmt->get_result();
 $questions = $questions_result->fetch_all(MYSQLI_ASSOC);
 $total_questions = count($questions);
 $stmt->close();

function getImagePath($dbPath)
{
    if (empty($dbPath))
        return null;

    $possiblePaths = [
        $dbPath,                             
        'teacher/' . $dbPath,                
        'admin/' . $dbPath,                  
        'uploads/' . basename($dbPath),      
        'admin/uploads/' . basename($dbPath) 
    ];

    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    return 'teacher/' . $dbPath; 
}

function getQuestionType($q)
{
    if (
        !empty($q['option_a']) || !empty($q['option_b']) ||
        !empty($q['option_c']) || !empty($q['option_d'])
    ) {
        return 'closed';
    }
    return 'open';
}
?>
<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($test_title); ?> | Test</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
    <script type="module" src="https://unpkg.com/mathlive?module"></script>
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #eef2ff;
            --dark: #1e293b;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: #f8fafc;
            padding-top: 80px;
            padding-bottom: 40px;
            user-select: none;
        }

        math-field {
            font-size: 1.4rem;
            background: #fff;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 8px;
            width: 100%;
            min-height: 70px;
            outline: none;
        }

        math-field:focus-within {
            border-color: var(--primary);
        }

        .top-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: white;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            padding: 10px 0;
        }

        .timer-box {
            background: var(--dark);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 100px;
            text-align: center;
        }

        .progress-fixed {
            position: fixed;
            top: 70px;
            left: 0;
            right: 0;
            height: 4px;
            background: #e2e8f0;
            z-index: 999;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary);
            width: 0%;
            transition: 0.3s;
        }

        .q-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
            border: 1px solid #e2e8f0;
        }

        .q-header {
            background: #f8fafc;
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .q-body {
            padding: 25px;
        }

        .q-text {
            font-size: 1.1rem;
            color: #334155;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .opt-label {
            display: flex;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            transition: 0.2s;
            align-items: center;
            margin-bottom: 10px;
        }

        .opt-label:hover {
            border-color: #94a3b8;
        }

        .opt-input:checked+.opt-label {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .finish-area {
            margin-top: 30px;
            margin-bottom: 50px;
            padding: 20px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        .btn-finish {
            width: 100%;
            max-width: 400px;
            font-weight: bold;
            padding: 15px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.2);
            font-size: 1.1rem;
        }

        .btn-finish:hover {
            transform: translateY(-2px);
            transition: 0.3s;
        }

        @media (max-width: 768px) {
            body { padding-top: 70px; }
            .q-body { padding: 15px; }
            .top-nav .container { flex-direction: column; gap: 10px; }
            .timer-box { align-self: flex-end; }
        }
    </style>
</head>

<body oncontextmenu="return false;">

    <nav class="top-nav">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <h6 class="m-0 fw-bold text-truncate"><?= htmlspecialchars($test_title) ?></h6>
            </div>
            <div class="timer-box">
                <i class="fas fa-clock"></i>
                <span id="timerDisplay">00:00:00</span>
            </div>
        </div>
    </nav>
    <div class="progress-fixed">
        <div class="progress-fill" id="progressBar"></div>
    </div>

    <div class="container mt-4">
        <form id="testForm" action="check_result.php" method="POST">
            <input type="hidden" name="test_id" value="<?= $test_id ?>">
            <input type="hidden" name="practice_mode" value="<?= $is_practice_mode ? 1 : 0 ?>">

            <?php foreach ($questions as $idx => $q):
                $img = getImagePath($q['image_path']);
                $qType = getQuestionType($q);
                ?>
                <div class="q-card">
                    <div class="q-header">
                        <span class="fw-bold text-primary">Savol <?= $idx + 1 ?> / <?= $total_questions ?></span>
                        <span class="badge <?= $qType == 'closed' ? 'bg-success' : 'bg-warning' ?>">
                            <?= $qType == 'closed' ? 'Yopiq' : 'Ochiq' ?>
                        </span>
                    </div>
                    <div class="q-body">
                        <div class="q-text"><?= $q['question_text'] ?></div>
                        <?php if ($img): ?>
                            <div class="mb-4 text-center">
                                <img src="<?= $img ?>" class="img-fluid rounded" style="max-height: 250px; max-width: 100%;">
                            </div>
                        <?php endif; ?>

                        <?php if ($qType == 'closed'): ?>
                            <div class="row g-3">
                                <?php foreach (['a', 'b', 'c', 'd'] as $k):
                                    if (empty($q['option_' . $k]))
                                        continue;
                                    ?>
                                    <div class="col-md-6">
                                        <input type="radio" class="opt-input d-none" name="q[<?= $q['id'] ?>]"
                                            id="opt_<?= $q['id'] ?>_<?= $k ?>" value="<?= $k ?>">
                                        <label class="opt-label" for="opt_<?= $q['id'] ?>_<?= $k ?>">
                                            <b class="me-2"><?= strtoupper($k) ?>)</b>
                                            <span><?= htmlspecialchars($q['option_' . $k]) ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div>
                                <math-field id="mf_<?= $q['id'] ?>" virtual-keyboard-toggle-visibility="visible"
                                    menu-toggle-visibility="visible" math-virtual-keyboard-policy="auto"
                                    placeholder="Javobingizni bu yerga yozing...">
                                </math-field>
                                <input type="hidden" name="q[<?= $q['id'] ?>]" id="hidden_q_<?= $q['id'] ?>">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="finish-area text-center">
                <button type="button" class="btn btn-primary btn-finish" onclick="confirmSubmit()">
                    <i class="fas fa-check-circle me-2"></i> TESTNI YAKUNLASH
                </button>
                <p class="text-muted mt-2 mb-0">
                    <?= $is_practice_mode ? 'Siz mashq rejimidasiz. Vaqt chegarasi yo\'q.' : '' ?>
                </p>
            </div>
        </form>
    </div>

    <script>
    // 1. Serverdan kelgan soniyani aniq olamiz
    let timeLeft = <?php echo max(0, (int)$remaining_seconds); ?>;
    const form = document.getElementById('testForm');
    let timerInterval;

    function updateTimer() {
        // Agar vaqt tugagan bo'lsa
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            syncAllMathFields();
            alert('Vaqt tugadi! Test avtomatik ravishda yakunlanadi.');
            form.submit();
            return;
        }

        // Vaqtni formatlash (HH:MM:SS)
        let h = Math.floor(timeLeft / 3600);
        let m = Math.floor((timeLeft % 3600) / 60);
        let s = Math.floor(timeLeft % 60);
        
        let display = (h > 0 ? h + ":" : "") + 
                      (m < 10 ? "0" + m : m) + ":" + 
                      (s < 10 ? "0" + s : s);

        document.getElementById('timerDisplay').textContent = display;

        // 10 minutdan kam qolsa timer qizil bo'ladi
        if (timeLeft < 600) {
            document.querySelector('.timer-box').style.background = '#dc2626';
        }

        // Har soniyada 1 taga kamaytiramiz
        timeLeft--;
    }

    // Timerni ishga tushirish
    updateTimer();
    timerInterval = setInterval(updateTimer, 1000);

    // MathField va boshqa funksiyalar (o'zgarishsiz qolsin)
    document.querySelectorAll('math-field').forEach(mf => {
        mf.addEventListener('input', () => {
            const hiddenId = 'hidden_' + mf.id.replace('mf_', 'q_');
            const hiddenInput = document.getElementById(hiddenId);
            if (hiddenInput) {
                hiddenInput.value = mf.value;
            }
            updateProgress();
        });
    });

    function updateProgress() {
        const checkedOptions = document.querySelectorAll('.opt-input:checked').length;
        const filledMathFields = Array.from(document.querySelectorAll('math-field'))
            .filter(mf => mf.value.trim() !== "").length;

        const totalAnswered = checkedOptions + filledMathFields;
        const totalQ = <?= $total_questions ?>;
        const progressPercent = totalQ > 0 ? (totalAnswered / totalQ) * 100 : 0;

        document.getElementById('progressBar').style.width = progressPercent + "%";
    }

    function syncAllMathFields() {
        document.querySelectorAll('math-field').forEach(mf => {
            const hiddenId = 'hidden_' + mf.id.replace('mf_', 'q_');
            const hiddenInput = document.getElementById(hiddenId);
            if (hiddenInput) {
                hiddenInput.value = mf.value;
            }
        });
    }

    function confirmSubmit() {
        if (confirm("Testni yakunlashni istaysizmi? Qayta o'zgartirish imkoniyati bo'lmaydi.")) {
            syncAllMathFields();
            form.submit();
        }
    }
</script>
</body>

</html>