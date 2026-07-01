<?php
/**
 * Test Jarayoni - Responsive (Moslashuvchan) versiyasi
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Tashkent');

session_start();
require_once '../admin/config.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }

 $user_id = $_SESSION['user_id'];
 $test_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// --- LOGIKA ---
 $test_query = $pdo->prepare("
    SELECT t.*, f1.nomi as fan1_nomi, f2.nomi as fan2_nomi 
    FROM testlar t
    LEFT JOIN fanlar f1 ON t.birinchi_fan_id = f1.id
    LEFT JOIN fanlar f2 ON t.ikkinchi_fan_id = f2.id
    WHERE t.foydalanuvchi_id = ? AND (t.id = ? OR ? = 0) AND t.holat = 'jarayonda'
    ORDER BY t.id DESC LIMIT 1
");
 $test_query->execute([$user_id, $test_id, $test_id]);
 $test = $test_query->fetch(PDO::FETCH_ASSOC);

if (!$test) { header("Location: index.php"); exit(); }
 $test_id = $test['id'];

if (empty($test['boshlangan_vaqt'])) {
    $pdo->prepare("UPDATE testlar SET boshlangan_vaqt = NOW() WHERE id = ?")->execute([$test_id]);
    $test['boshlangan_vaqt'] = date('Y-m-d H:i:s');
}

// Testni yakunlash
if (isset($_GET['finish']) && $_GET['finish'] == 1) {
    $stmt = $pdo->prepare("SELECT ts.javob, s.togri_javob, ts.fan_id FROM test_savollari ts JOIN savollar s ON ts.savol_id = s.id WHERE ts.test_id = ?");
    $stmt->execute([$test_id]);
    $all_res = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_score = 0;
    foreach ($all_res as $r) {
        if (!empty($r['javob']) && trim($r['javob']) == trim($r['togri_javob'])) {
            if (in_array($r['fan_id'], [1, 2, 3])) $total_score += 1.1;
            elseif ($r['fan_id'] == $test['birinchi_fan_id']) $total_score += 3.1;
            elseif ($r['fan_id'] == $test['ikkinchi_fan_id']) $total_score += 2.1;
        }
    }
    $upd = $pdo->prepare("UPDATE testlar SET holat = 'tugagan', tugagan_vaqt = NOW(), umumiy_ball = ? WHERE id = ?");
    $upd->execute([$total_score, $test_id]);
    header("Location: results.php?id=" . $test_id);
    exit();
}

// Savollarni generatsiya qilish
 $check_q = $pdo->prepare("SELECT COUNT(*) FROM test_savollari WHERE test_id = ?");
 $check_q->execute([$test_id]);
if ($check_q->fetchColumn() == 0) {
    $plan = [
        ['id' => 1, 'limit' => 10], ['id' => 2, 'limit' => 10], ['id' => 3, 'limit' => 10],
        ['id' => $test['birinchi_fan_id'], 'limit' => 30], ['id' => $test['ikkinchi_fan_id'], 'limit' => 30]
    ];
    $pdo->beginTransaction();
    try {
        $tartib = 1;
        foreach ($plan as $p) {
            $s = $pdo->prepare("SELECT id FROM savollar WHERE fan_id = ? AND status = 1 ORDER BY RAND() LIMIT ?");
            $s->execute([$p['id'], $p['limit']]);
            foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $sid) {
                $pdo->prepare("INSERT INTO test_savollari (test_id, savol_id, fan_id, tartib_raqam) VALUES (?,?,?,?)")->execute([$test_id, $sid, $p['id'], $tartib++]);
            }
        }
        $pdo->commit();
    } catch (Exception $e) { $pdo->rollBack(); die("Xatolik: " . $e->getMessage()); }
}

// Savollarni olish
 $savollar_stmt = $pdo->prepare("SELECT ts.*, s.savol_matni, s.rasm as savol_rasm FROM test_savollari ts JOIN savollar s ON ts.savol_id = s.id WHERE ts.test_id = ? ORDER BY ts.tartib_raqam ASC");
 $savollar_stmt->execute([$test_id]);
 $all_questions = $savollar_stmt->fetchAll(PDO::FETCH_ASSOC);

 $variants = [];
 $v_stmt = $pdo->prepare("SELECT * FROM variantlar WHERE savol_id IN (SELECT savol_id FROM test_savollari WHERE test_id = ?) ORDER BY variant_harf ASC");
 $v_stmt->execute([$test_id]);
foreach ($v_stmt->fetchAll(PDO::FETCH_ASSOC) as $v) { $variants[$v['savol_id']][] = $v; }

// --- QAT'IY UI TARTIBI ---
 $final_display_data = [];
 $fan_names = [
    1 => 'ONA TILI',
    2 => 'MATEMATIKA',
    3 => 'TARIX'
];
 $fan_names[$test['birinchi_fan_id']] = mb_strtoupper($test['fan1_nomi']);
 $fan_names[$test['ikkinchi_fan_id']] = mb_strtoupper($test['fan2_nomi']);

foreach ($fan_names as $fan_id => $fan_name) {
    $final_display_data[$fan_name] = []; 
}

foreach ($all_questions as $idx => $q) {
    if (isset($fan_names[$q['fan_id']])) {
        $name = $fan_names[$q['fan_id']];
        $final_display_data[$name][] = ['index' => $idx, 'q' => $q];
    }
}

 $end_time_timestamp = strtotime($test['boshlangan_vaqt']) + (180 * 60);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $upd = $pdo->prepare("UPDATE test_savollari SET javob = ? WHERE id = ? AND test_id = ?");
    echo json_encode(['success' => $upd->execute([$_POST['javob'], $_POST['ts_id'], $test_id])]);
    exit();
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Test Jarayoni</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <script>
        window.MathJax = { tex: { inlineMath: [['$', '$'], ['\\(', '\\)']] }, svg: { fontCache: 'global' }, startup: { ready: () => { MathJax.startup.defaultReady(); window.mathJaxReady = true; } } };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-svg.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; -webkit-tap-highlight-color: transparent; }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        
        /* Navigation Buttons */
        .nav-btn { transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); font-weight: 700; touch-action: manipulation; }
        .nav-btn:active { transform: scale(0.95); }
        
        .nav-btn.active-question {
            background-color: #4f46e5;
            color: white;
            border-color: #4f46e5;
            box-shadow: 0 0 0 2px white, 0 0 0 4px #4f46e5;
            z-index: 10;
        }
        .nav-btn.answered { background-color: #10b981; color: white; border-color: #10b981; }
        
        /* Variants */
        .variant-card { transition: all 0.2s; touch-action: manipulation; cursor: pointer; }
        .variant-card:hover { border-color: #4f46e5; background-color: #eef2ff; }
        .variant-card.selected { background-color: #eef2ff; border-color: #4f46e5; color: #4338ca; }
        
        .variant-circle { transition: all 0.2s; flex-shrink: 0; }
        .variant-card.selected .variant-circle { background-color: #4f46e5; color: white; }
        
        /* Glassmorphism overlay */
        .glass-overlay { background: rgba(0,0,0,0.5); backdrop-filter: blur(2px); }
    </style>
</head>
<body class="h-screen flex flex-col overflow-hidden text-slate-700">

    <!-- HEADER -->
    <header class="bg-white border-b border-gray-200 px-3 sm:px-6 py-2 sm:py-3 flex justify-between items-center shadow-sm z-30 h-14 sm:h-16 shrink-0">
        <div class="flex items-center gap-3">
            <button id="menuToggle" class="lg:hidden text-slate-500 text-lg sm:text-xl p-2 -ml-2 rounded-full hover:bg-slate-100 focus:outline-none">
                <i class="fas fa-bars"></i>
            </button>
            <div class="flex flex-col justify-center">
                <span class="font-black text-base sm:text-xl text-slate-800 leading-none tracking-tight">TOL - EXAM <span class="text-indigo-600">#<?= $test_id ?></span></span>
                <span class="text-[10px] sm:text-xs text-slate-400 font-semibold mt-1 uppercase hidden sm:block">ID: <?= $user_id ?></span>
            </div>
        </div>
        
        <div class="flex items-center gap-3 sm:gap-6">
            <div class="flex flex-col items-end">
                <span class="text-[10px] text-slate-400 font-bold uppercase hidden sm:block">Qolgan vaqt</span>
                <span id="timer" class="text-lg sm:text-2xl font-black text-rose-600 tabular-nums leading-none">00:00:00</span>
            </div>

            <a href="?id=<?= $test_id ?>&finish=1" onclick="return confirm('Testni yakunlamoqchimisiz?')" 
               class="bg-rose-500 hover:bg-rose-600 active:bg-rose-700 text-white px-3 sm:px-5 py-1.5 sm:py-2 rounded-lg font-bold text-xs sm:text-sm shadow-md transition flex items-center gap-1.5 sm:gap-2">
                <i class="fas fa-stop"></i> <span class="hidden sm:inline">TUGATISH</span>
            </a>
        </div>
    </header>

    <!-- MAIN CONTAINER -->
    <div class="flex flex-1 overflow-hidden relative">
        
        <!-- SIDEBAR (Off-canvas on mobile) -->
        <aside id="sidebar" class="absolute lg:static inset-y-0 left-0 w-[85%] sm:w-80 bg-white border-r border-gray-200 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out z-40 flex flex-col h-full shadow-2xl lg:shadow-none">
            
            <!-- Sidebar Header (Mobile Only) -->
            <div class="lg:hidden p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <span class="font-bold text-slate-700">Savollar bo'limi</span>
                <button onclick="toggleMenu()" class="text-slate-500 hover:text-slate-800 p-1"><i class="fas fa-times text-lg"></i></button>
            </div>

            <div class="p-3 sm:p-4 overflow-y-auto flex-1 custom-scrollbar bg-slate-50">
                <?php foreach ($final_display_data as $fan_name => $qs): ?>
                    <div class="mb-6 last:mb-2">
                        <div class="sticky top-0 bg-slate-50/95 backdrop-blur py-2 mb-2 border-b border-slate-200 z-10 flex justify-between items-end">
                            <h3 class="text-[10px] sm:text-xs font-black text-slate-500 uppercase tracking-wider truncate pr-2"><?= htmlspecialchars($fan_name) ?></h3>
                            <span class="text-[9px] sm:text-[10px] text-slate-400 font-bold bg-slate-200 px-1.5 py-0.5 rounded"><?= count($qs) ?></span>
                        </div>
                        
                        <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                            <?php foreach ($qs as $item): ?>
                                <button onclick="loadQ(<?= $item['index'] ?>); closeMobileMenu()" 
                                    class="nav-btn w-full aspect-square rounded-md border border-slate-300 bg-white flex items-center justify-center text-[10px] sm:text-sm shadow-sm text-slate-600
                                    <?= !empty($item['q']['javob']) ? 'answered' : '' ?>
                                    " 
                                    id="nav-<?= $item['index'] ?>">
                                    <?= $item['index'] + 1 ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="p-2 sm:p-4 border-t border-gray-200 bg-white text-center shrink-0">
                <span class="text-[9px] sm:text-[10px] text-gray-400 font-semibold tracking-wide">TIZIM v2.1 &copy; <?= date('Y') ?></span>
            </div>
        </aside>

        <!-- Overlay -->
        <div id="overlay" class="fixed inset-0 glass-overlay z-30 hidden lg:hidden transition-opacity opacity-0" onclick="toggleMenu()"></div>

        <!-- QUESTION AREA -->
        <main class="flex-1 overflow-y-auto bg-slate-100 p-2 sm:p-4 lg:p-8 w-full relative">
            <div class="max-w-4xl mx-auto pb-20">
                
                <!-- Card -->
                <div class="bg-white rounded-xl shadow-lg border border-slate-200 p-4 sm:p-6 lg:p-10 min-h-[400px] flex flex-col justify-between">
                    
                    <!-- Top Bar -->
                    <div class="flex justify-between items-center mb-4 sm:mb-6 pb-3 sm:pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded text-[10px] sm:text-xs font-black uppercase tracking-wide border border-indigo-100">
                                Savol <span id="qNumDisplay" class="text-sm sm:text-lg ml-1">1</span>
                            </span>
                        </div>
                        <div class="flex gap-1">
                            <button onclick="prevQ()" class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 flex items-center justify-center transition text-slate-500">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button onclick="nextQ()" class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 flex items-center justify-center transition text-slate-500">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Content -->
                    <div id="qContent" class="flex-1">
                        <!-- JS fills this -->
                    </div>

                </div>
            </div>
        </main>
    </div>

    <script>
        const questions = <?= json_encode($all_questions) ?>;
        const variants = <?= json_encode($variants) ?>;
        let currentIdx = 0;
        const endTimeSec = <?= $end_time_timestamp ?>;

        const qContent = document.getElementById('qContent');
        const qNumDisplay = document.getElementById('qNumDisplay');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        function toggleMenu() {
            const isClosed = sidebar.classList.contains('-translate-x-full');
            if (isClosed) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                // Small timeout to allow transition
                setTimeout(() => overlay.classList.remove('opacity-0'), 10);
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('opacity-0');
                setTimeout(() => overlay.classList.add('hidden'), 300);
            }
        }

        function closeMobileMenu() {
            if (window.innerWidth < 1024) {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('opacity-0');
                setTimeout(() => overlay.classList.add('hidden'), 300);
            }
        }

        document.getElementById('menuToggle').addEventListener('click', toggleMenu);

        function loadQ(idx) {
            if (idx < 0 || idx >= questions.length) return;
            currentIdx = idx;
            const q = questions[idx];
            const vars = variants[q.savol_id] || [];

            document.querySelectorAll('.nav-btn').forEach(el => el.classList.remove('active-question'));
            const navBtn = document.getElementById(`nav-${idx}`);
            if(navBtn) navBtn.classList.add('active-question');

            qNumDisplay.innerText = idx + 1;

            let html = `
                <div class="prose prose-sm sm:prose-base max-w-none text-slate-800 mb-4 sm:mb-8 font-medium leading-relaxed">
                    ${q.savol_matni}
                </div>
            `;

            if (q.savol_rasm) {
                html += `
                    <div class="mb-6 sm:mb-8 flex justify-center bg-slate-50 p-2 sm:p-4 rounded-lg border border-slate-200 overflow-hidden">
                        <img src="../uploads/savollar/${q.savol_rasm}" class="max-h-60 sm:max-h-80 object-contain w-auto">
                    </div>
                `;
            }

            html += `<div class="grid grid-cols-1 gap-2 sm:gap-3 md:grid-cols-2">`;
            vars.forEach(v => {
                const isSelected = q.javob === v.variant_harf;
                const selectedClass = isSelected ? 'selected ring-2 ring-indigo-500 ring-offset-1' : 'bg-white border-slate-200 hover:border-indigo-300';
                const circleClass = isSelected ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500';
                
                let variantImg = '';
                if (v.rasm) {
                    variantImg = `<img src="../uploads/variantlar/${v.rasm}" class="h-10 w-10 sm:h-12 sm:w-12 object-cover rounded mb-2 border shadow-sm">`;
                }

                html += `
                    <button onclick="saveAns(${q.id},'${v.variant_harf}',this)" 
                        class="variant-card relative w-full text-left p-3 sm:p-4 rounded-lg border-2 ${selectedClass} flex items-start gap-3 group">
                        <div class="variant-circle w-8 h-8 sm:w-9 sm:h-9 rounded-md flex items-center justify-center font-black text-sm ${circleClass}">
                            ${v.variant_harf}
                        </div>
                        <div class="flex-1 min-w-0">
                            ${variantImg}
                            <div class="text-sm sm:text-base text-slate-700 font-medium leading-snug break-words">
                                ${v.variant_matni || 'Rasm javob'}
                            </div>
                        </div>
                    </button>
                `;
            });
            html += `</div>`;

            qContent.innerHTML = html;
            
            if (window.MathJax && window.mathJaxReady) {
                MathJax.typesetPromise([qContent]).catch((err) => console.log(err));
            }
            
            // Scroll savolni tepaga olib chiqish
            document.querySelector('main').scrollTop = 0;
        }

        function nextQ() { if (currentIdx < questions.length - 1) loadQ(currentIdx + 1); }
        function prevQ() { if (currentIdx > 0) loadQ(currentIdx - 1); }

        function saveAns(tsId, char, btn) {
            const buttons = document.querySelectorAll('.variant-card');
            buttons.forEach(b => {
                b.classList.remove('selected', 'ring-2', 'ring-indigo-500', 'ring-offset-1');
                b.classList.add('bg-white', 'border-slate-200');
                const circle = b.querySelector('.variant-circle');
                circle.classList.remove('bg-indigo-600', 'text-white');
                circle.classList.add('bg-slate-100', 'text-slate-500');
            });

            btn.classList.remove('bg-white', 'border-slate-200');
            btn.classList.add('selected', 'ring-2', 'ring-indigo-500', 'ring-offset-1');
            const circle = btn.querySelector('.variant-circle');
            circle.classList.remove('bg-slate-100', 'text-slate-500');
            circle.classList.add('bg-indigo-600', 'text-white');

            const fd = new FormData(); 
            fd.append('action', 'save'); fd.append('ts_id', tsId); fd.append('javob', char);
            
            fetch(window.location.href, { method: 'POST', body: fd }).then(() => {
                questions[currentIdx].javob = char;
                const navBtn = document.getElementById(`nav-${currentIdx}`);
                if(navBtn) navBtn.classList.add('answered');
            });
        }

        setInterval(() => {
            let timeLeft = Math.floor(endTimeSec - (Date.now() / 1000));
            if(timeLeft <= 0) { window.location.href = "?id=<?= $test_id ?>&finish=1"; return; }
            let h = Math.floor(timeLeft / 3600);
            let m = Math.floor((timeLeft % 3600) / 60);
            let s = timeLeft % 60;
            document.getElementById('timer').innerText = 
                `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        }, 1000);

        // Klaviatura navigatsiya
        document.addEventListener('keydown', (e) => {
            if (e.target.tagName === 'TEXTAREA' || e.target.tagName === 'INPUT') return;
            if (e.key === 'ArrowRight') nextQ();
            if (e.key === 'ArrowLeft') prevQ();
        });

        loadQ(0);
    </script>
</body>
</html>