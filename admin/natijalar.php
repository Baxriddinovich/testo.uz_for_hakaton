<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php'; 

// Auth check
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- EXCEL EXPORT LOGIC (O'zgarmas) ---
function getGradeColor($grade) {
    if (!$grade) return '#FFFFFF';
    $g = strtoupper(trim($grade));
    if ($g == '5' || strpos($g, 'A+') !== false) return '#C6EFCE';
    if (strpos($g, 'A') !== false) return '#D9EAD3';
    if (strpos($g, 'B') !== false) return '#FCE8B2';
    if (strpos($g, 'C') !== false) return '#F4CCCC';
    if (strpos($g, 'D') !== false || strpos($g, 'F') !== false) return '#FFC7CE';
    return '#FFFFFF';
}

function getTextColor($grade) {
    if (!$grade) return '#000000';
    $g = strtoupper(trim($grade));
    if (strpos($g, 'A') !== false || $g == '5') return '#006100';
    if (strpos($g, 'D') !== false || strpos($g, 'F') !== false) return '#9C0006';
    return '#000000'; 
}

if (isset($_GET['export_excel']) && isset($_GET['test_id'])) {
    // ... (Excel export kodi to'liq saqlanmoqda, chunki u backend logic) ...
    $export_test_id = intval($_GET['test_id']);
    $stmt = $pdo->prepare("SELECT title, test_code, is_rasch FROM tests WHERE id = ?");
    $stmt->execute([$export_test_id]);
    $test_info = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$test_info) die("Test topilmadi.");
    $is_rasch = ($test_info['is_rasch'] == 1);
    $filename = preg_replace('/[^A-Za-z0-9\-]/', '_', $test_info['title']) . "_natijalar.xls";
    
    $sql_results = "SELECT r.*, u.name, u.login FROM results r JOIN users u ON r.user_id = u.id WHERE r.test_id = ? ORDER BY r.score DESC, r.created_at ASC";
    $stmtRes = $pdo->prepare($sql_results);
    $stmtRes->execute([$export_test_id]);
    $results = $stmtRes->fetchAll(PDO::FETCH_ASSOC);

    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename={$filename}");
    header("Pragma: no-cache");
    header("Expires: 0");

    // XML Output (Sizning asl kodingiz)
    echo '<?xml version="1.0" encoding="UTF-8"?><?mso-application progid="Excel.Sheet"?><Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Styles><Style ss:ID="Default"><Alignment ss:Vertical="Center"/><Font ss:FontName="Arial" ss:Size="11"/></Style><Style ss:ID="Title"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Arial" ss:Size="16" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#4F81BD" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2"/></Borders></Style><Style ss:ID="Header"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Arial" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#4F81BD" ss:Pattern="Solid"/><Borders><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FFFFFF"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FFFFFF"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FFFFFF"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#FFFFFF"/></Borders></Style><Style ss:ID="CellCenter"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/></Borders></Style><Style ss:ID="CellLeft"><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Borders><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/></Borders></Style><Style ss:ID="CellCorrect"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:Bold="1" ss:Color="#006100"/><Interior ss:Color="#C6EFCE" ss:Pattern="Solid"/><Borders><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/></Borders></Style><Style ss:ID="CellWrong"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:Bold="1" ss:Color="#9C0006"/><Interior ss:Color="#FFC7CE" ss:Pattern="Solid"/><Borders><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/></Borders></Style><Style ss:ID="CellWrongZero"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:Bold="1"/><Borders><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D3D3D3"/></Borders></Style></Styles><Worksheet ss:Name="Natijalar"><Table>';

    echo '<Column ss:Width="40"/><Column ss:Width="250"/><Column ss:Width="120"/><Column ss:Width="80"/><Column ss:Width="80"/><Column ss:Width="80"/>' . ($is_rasch ? '<Column ss:Width="100"/><Column ss:Width="100"/>' : '<Column ss:Width="100"/>') . '<Column ss:Width="150"/>';
    $colspan = $is_rasch ? 8 : 7;
    echo '<Row ss:Height="30"><Cell ss:MergeAcross="' . ($colspan) . '" ss:StyleID="Title"><Data ss:Type="String">' . htmlspecialchars($test_info['title']) . ' - Natijalar</Data></Cell></Row>';
    echo '<Row ss:Height="25"><Cell ss:StyleID="Header"><Data ss:Type="String">T/R</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">F.I.SH</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Login</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">To\'g\'ri</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Xato</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Jami</Data></Cell>';
    if ($is_rasch) { echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Rasch Ball</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Daraja</Data></Cell>'; } else { echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Foiz</Data></Cell>'; }
    echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Vaqt</Data></Cell></Row>';
    
    $rank = 1;
    foreach ($results as $row) {
        $correct = $row['score'];
        $total = $row['total_questions'];
        $wrong = $total - $correct;
        $percent = ($total > 0) ? round(($correct / $total) * 100, 1) : 0;
        $grade = $row['grade'] ?? '-';
        $bg_color = getGradeColor($grade);
        $txt_color = getTextColor($grade);

        echo '<Row ss:Height="20">';
        echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">' . $rank . '</Data></Cell>';
        echo '<Cell ss:StyleID="CellLeft"><Data ss:Type="String">' . htmlspecialchars($row['name']) . '</Data></Cell>';
        echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . htmlspecialchars($row['login']) . '</Data></Cell>';
        echo '<Cell ss:StyleID="CellCorrect"><Data ss:Type="Number">' . $correct . '</Data></Cell>';
        $wrong_style = ($wrong > 0) ? 'CellWrong' : 'CellWrongZero';
        echo '<Cell ss:StyleID="' . $wrong_style . '"><Data ss:Type="Number">' . $wrong . '</Data></Cell>';
        echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">' . $total . '</Data></Cell>';
        if ($is_rasch) {
            $rasch_score = $row['rasch_score'] ?? '-';
            echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $rasch_score . '</Data></Cell>';
            echo '<Cell ss:StyleID="CellCenter"><Interior ss:Color="' . $bg_color . '" ss:Pattern="Solid"/><Font ss:Bold="1" ss:Color="' . $txt_color . '"/><Data ss:Type="String">' . htmlspecialchars($grade) . '</Data></Cell>';
        } else { echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $percent . '%</Data></Cell>'; }
        echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . date("d.m.Y H:i", strtotime($row['created_at'])) . '</Data></Cell></Row>';
        $rank++;
    }
    echo '</Table></Worksheet></Workbook>';
    exit;
}

// --- DELETE RESULT LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_result_id'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) die("Xavfsizlik xatosi.");
    $result_id = intval($_POST['delete_result_id']);
    $redirect_test_id = intval($_POST['test_id']);
    $stmt = $pdo->prepare("DELETE FROM results WHERE id = ?");
    $msg = $stmt->execute([$result_id]) ? "deleted" : "error";
    header("Location: natijalar.php?test_id={$redirect_test_id}&msg={$msg}");
    exit;
}

 $test_id = isset($_GET['test_id']) ? intval($_GET['test_id']) : null;
 $message = '';
 $message_type = '';
if (isset($_GET['msg'])) {
    $message = ($_GET['msg'] == 'deleted') ? "Natija muvaffaqiyatli o'chirildi." : "Xatolik yuz berdi.";
    $message_type = ($_GET['msg'] == 'deleted') ? "success" : "danger";
}
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Natijalar | EduPro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        dark: { 900: '#0B0C15', 800: '#151725', 700: '#1F2235' },
                        brand: { 500: '#6366f1', 600: '#4f46e5' }
                    }
                }
            }
        }
    </script>

    <style>
        body { background-color: #0B0C15; color: #e2e8f0; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        
        .glass-panel {
            background: rgba(21, 23, 37, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }

        .glass-sidebar {
            background: rgba(11, 12, 21, 0.95);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .glow-box:hover {
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.15);
            border-color: rgba(99, 102, 241, 0.3);
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
            transform: translateY(20px);
        }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
    </style>
</head>

<body class="antialiased overflow-hidden">
    <div class="flex h-screen">
        <!-- SIDEBAR -->
        <aside class="w-20 lg:w-64 flex flex-col justify-between glass-sidebar fixed inset-y-0 left-0 z-50 transition-all duration-300">
            <div>
                <div class="h-20 flex items-center justify-center lg:justify-start lg:px-8 border-b border-white/5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center shadow-lg shadow-brand-500/30">
                        <i class="fas fa-layer-group text-white text-lg"></i>
                    </div>
                    <span class="ml-3 font-bold text-xl tracking-wide hidden lg:block text-white">Edu<span class="text-brand-500">Pro</span></span>
                </div>

                <nav class="mt-8 px-2 lg:px-4 space-y-2">
                    <a href="dashboard.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-home w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Dashboard</span>
                    </a>
                    <a href="users.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-users w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Foydalanuvchilar</span>
                    </a>
                    <a href="tests.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-flask w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Testlar</span>
                    </a>
                    <a href="natijalar.php" class="flex items-center gap-4 px-4 py-3 rounded-xl bg-brand-500/10 text-brand-500 border border-brand-500/20 group transition-all duration-200">
                        <i class="fas fa-chart-pie w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Natijalar</span>
                        <div class="ml-auto w-1.5 h-1.5 rounded-full bg-brand-500 shadow-[0_0_10px_#6366f1] hidden lg:block"></div>
                    </a>
                </nav>
            </div>

            <div class="p-4 border-t border-white/5">
                <a href="?action=logout" class="flex items-center justify-center lg:justify-start gap-4 px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all duration-200 group">
                    <i class="fas fa-sign-out-alt w-5 text-center group-hover:translate-x-1 transition-transform"></i>
                    <span class="font-medium hidden lg:block">Chiqish</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT WRAPPER -->
        <div class="flex-1 lg:ml-64 relative">
            <!-- Ambient Glow -->
            <div class="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-brand-500/10 rounded-full blur-[100px] pointer-events-none"></div>
            
            <!-- HEADER -->
            <header class="h-20 flex items-center justify-between px-8 z-40 sticky top-0 glass-panel border-t-0 border-l-0 border-r-0">
                <div>
                    <h2 class="text-2xl font-bold text-white fade-in-up">Test Natijalari</h2>
                    <p class="text-sm text-slate-400 fade-in-up delay-100">Barcha testlarning statistikasi va tafsilotlari</p>
                </div>

                <div class="flex items-center gap-6 fade-in-up delay-100">
                    <div class="hidden md:flex items-center bg-dark-800/50 border border-white/10 rounded-full px-4 py-2 focus-within:border-brand-500/50 transition-colors">
                        <i class="fas fa-search text-slate-500 text-sm"></i>
                        <input type="text" placeholder="Qidirish..." class="bg-transparent border-none outline-none text-sm text-white px-3 w-48 placeholder-slate-500">
                    </div>
                    <div class="flex items-center gap-3 pl-6 border-l border-white/10">
                        <div class="text-right hidden sm:block">
                            <p class="text-sm font-semibold text-white">Admin</p>
                            <p class="text-xs text-brand-500">Super Admin</p>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-gradient-to-r from-slate-700 to-slate-600 border border-white/20 p-[1px]">
                            <img src="https://ui-avatars.com/api/?name=Admin&background=6366f1&color=fff" class="w-full h-full rounded-full" alt="Admin">
                        </div>
                    </div>
                </div>
            </header>

            <!-- CONTENT SCROLL AREA -->
            <main class="p-8 overflow-y-auto h-[calc(100vh-80px)]">
                <?php if ($message): ?>
                    <div class="mb-8 p-4 rounded-xl flex items-center gap-3 border <?= $message_type == 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400' ?> fade-in-up">
                        <i class="fas <?= $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                        <span class="font-medium"><?= $message ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!$test_id): ?>
                    <!-- TEST SELECTION VIEW -->
                    <div class="fade-in-up">
                        <div class="flex gap-2 mb-8 bg-dark-800/50 border border-white/10 p-1 rounded-xl w-fit">
                            <button onclick="switchTab('admin')" id="tab-btn-admin" class="px-6 py-2.5 rounded-lg text-sm font-bold transition-all duration-200 bg-brand-500 text-white shadow-md">
                                Admin Testlari
                            </button>
                            <button onclick="switchTab('teacher')" id="tab-btn-teacher" class="px-6 py-2.5 rounded-lg text-sm font-bold transition-all duration-200 text-slate-400 hover:text-white">
                                O'qituvchi Testlari
                            </button>
                        </div>

                        <?php
                        $sqlAll = "SELECT t.*, u.role as author_role, u.name as author_name,
                                  (SELECT COUNT(*) FROM results WHERE test_id = t.id) as result_count 
                                  FROM tests t
                                  LEFT JOIN users u ON t.created_by = u.id
                                  ORDER BY t.id DESC";
                        $stmtAll = $pdo->query($sqlAll);
                        $adminTests = [];
                        $teacherTests = [];
                        while ($row = $stmtAll->fetch(PDO::FETCH_ASSOC)) {
                            if ($row['author_role'] == 'teacher') $teacherTests[] = $row;
                            else $adminTests[] = $row;
                        }
                        ?>

                        <!-- Admin Tests Grid -->
                        <div id="admin-grid" class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
                            <?php foreach ($adminTests as $t): ?>
                                <div class="glass-panel rounded-2xl p-6 relative group border border-white/5 hover:border-brand-500/30 transition-all duration-300 glow-box">
                                    <div class="flex justify-between items-start mb-4">
                                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center text-white text-lg shadow-lg shadow-brand-500/20">
                                            <i class="fas fa-shield-alt"></i>
                                        </div>
                                        <span class="bg-red-500/10 text-red-400 text-[10px] font-bold px-2 py-1 rounded border border-red-500/20">ADMIN</span>
                                    </div>
                                    <h3 class="font-bold text-lg text-white mb-2"><?= htmlspecialchars($t['title']) ?></h3>
                                    <div class="flex items-center gap-3 text-xs text-slate-400 font-mono mb-4">
                                        <span class="bg-white/5 px-2 py-1 rounded border border-white/5">#<?= $t['test_code'] ?></span>
                                        <?php if($t['is_rasch']): ?><span class="text-yellow-400">RASCH</span><?php endif; ?>
                                    </div>
                                    <div class="flex items-center justify-between pt-4 border-t border-white/5">
                                        <span class="text-sm text-slate-500"><i class="fas fa-users"></i> <?= $t['result_count'] ?> ta</span>
                                        <a href="natijalar.php?test_id=<?= $t['id'] ?>" class="bg-brand-600 hover:bg-brand-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                                            Ko'rish
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if(empty($adminTests)): ?>
                                <div class="col-span-full text-center py-12 text-slate-500 border-2 border-dashed border-white/10 rounded-2xl">Testlar topilmadi.</div>
                            <?php endif; ?>
                        </div>

                        <!-- Teacher Tests Grid (Hidden by default) -->
                        <div id="teacher-grid" class="hidden grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
                            <?php foreach ($teacherTests as $t): ?>
                                <div class="glass-panel rounded-2xl p-6 relative group border border-white/5 hover:border-emerald-500/30 transition-all duration-300">
                                    <div class="flex justify-between items-start mb-4">
                                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white text-lg shadow-lg shadow-emerald-500/20">
                                            <i class="fas fa-chalkboard-teacher"></i>
                                        </div>
                                        <span class="bg-emerald-500/10 text-emerald-400 text-[10px] font-bold px-2 py-1 rounded border border-emerald-500/20">TEACHER</span>
                                    </div>
                                    <h3 class="font-bold text-lg text-white mb-2"><?= htmlspecialchars($t['title']) ?></h3>
                                    <div class="text-xs text-slate-500 mb-2"><?= htmlspecialchars($t['author_name']) ?></div>
                                    <div class="flex items-center gap-3 text-xs text-slate-400 font-mono mb-4">
                                        <span class="bg-white/5 px-2 py-1 rounded border border-white/5">#<?= $t['test_code'] ?></span>
                                        <?php if($t['is_rasch']): ?><span class="text-yellow-400">RASCH</span><?php endif; ?>
                                    </div>
                                    <div class="flex items-center justify-between pt-4 border-t border-white/5">
                                        <span class="text-sm text-slate-500"><i class="fas fa-users"></i> <?= $t['result_count'] ?> ta</span>
                                        <a href="natijalar.php?test_id=<?= $t['id'] ?>" class="bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                                            Ko'rish
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if(empty($teacherTests)): ?>
                                <div class="col-span-full text-center py-12 text-slate-500 border-2 border-dashed border-white/10 rounded-2xl">Testlar topilmadi.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- DETAILED RESULTS VIEW -->
                    <?php
                        $stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ?");
                        $stmt->execute([$test_id]);
                        $current_test = $stmt->fetch(PDO::FETCH_ASSOC);
                        if (!$current_test) die("<div class='text-red-500'>Test topilmadi!</div>");

                        $is_rasch_active = ($current_test['is_rasch'] == 1);
                        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                        $results_per_page = 20;
                        $offset = ($page - 1) * $results_per_page;

                        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM results WHERE test_id = ?");
                        $countStmt->execute([$test_id]);
                        $total_results = $countStmt->fetchColumn();
                        $total_pages = ceil($total_results / $results_per_page);

                        $sql_rows = "SELECT r.*, u.name, u.login FROM results r JOIN users u ON r.user_id = u.id WHERE r.test_id = ? ORDER BY r.score DESC, r.created_at ASC LIMIT $results_per_page OFFSET $offset";
                        $stmtRes = $pdo->prepare($sql_rows);
                        $stmtRes->execute([$test_id]);
                        $results = $stmtRes->fetchAll(PDO::FETCH_ASSOC);
                        
                        $sql_stats = "SELECT COUNT(*) as cnt, AVG(score) as avg_score, MAX(score) as max_score FROM results WHERE test_id = ?";
                        $stmtStats = $pdo->prepare($sql_stats);
                        $stmtStats->execute([$test_id]);
                        $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);
                        $total_students = $stats['cnt'] ?? 0;
                        $avg_score = $total_students > 0 ? round($stats['avg_score'], 1) : 0;
                        $max_score = $stats['max_score'] ?? 0;
                    ?>

                    <div class="fade-in-up">
                        <!-- Breadcrumb & Actions -->
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                            <div class="flex items-center gap-2 text-sm text-slate-400">
                                <a href="natijalar.php" class="hover:text-brand-500 transition-colors"><i class="fas fa-home"></i></a>
                                <i class="fas fa-chevron-right text-xs"></i>
                                <span class="text-white font-medium"><?= htmlspecialchars($current_test['title']) ?></span>
                            </div>
                            <div class="flex gap-3">
                                <a href="?test_id=<?= $test_id ?>&export_excel=1" class="bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-lg shadow-emerald-500/20 transition-all flex items-center gap-2">
                                    <i class="fas fa-file-excel"></i> Excel yuklash
                                </a>
                                <a href="natijalar.php" class="glass-panel hover:bg-white/5 text-white px-4 py-2 rounded-lg text-sm font-medium transition-all flex items-center gap-2">
                                    <i class="fas fa-arrow-left"></i> Ortga
                                </a>
                            </div>
                        </div>

                        <!-- Stats Cards -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                            <div class="glass-panel p-6 rounded-2xl border-l-4 border-l-brand-500">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="text-slate-400 text-sm mb-1">Qatnashchilar</p>
                                        <h3 class="text-3xl font-bold text-white"><?= $total_students ?></h3>
                                    </div>
                                    <div class="w-10 h-10 rounded-lg bg-brand-500/20 text-brand-500 flex items-center justify-center">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="glass-panel p-6 rounded-2xl border-l-4 border-l-emerald-500">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="text-slate-400 text-sm mb-1">O'rtacha Ball</p>
                                        <h3 class="text-3xl font-bold text-white"><?= $avg_score ?></h3>
                                    </div>
                                    <div class="w-10 h-10 rounded-lg bg-emerald-500/20 text-emerald-500 flex items-center justify-center">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="glass-panel p-6 rounded-2xl border-l-4 border-l-yellow-500">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="text-slate-400 text-sm mb-1">Eng yuqori ball</p>
                                        <h3 class="text-3xl font-bold text-white"><?= $max_score ?></h3>
                                    </div>
                                    <div class="w-10 h-10 rounded-lg bg-yellow-500/20 text-yellow-500 flex items-center justify-center">
                                        <i class="fas fa-trophy"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Results Table -->
                        <div class="glass-panel rounded-2xl overflow-hidden">
                            <div class="p-6 border-b border-white/5 flex flex-col md:flex-row justify-between items-center gap-4">
                                <h3 class="font-bold text-white flex items-center gap-2">
                                    <i class="fas fa-list-ol text-brand-500"></i> Talabalar Ro'yxati
                                </h3>
                                <div class="relative w-full md:w-auto">
                                    <input type="text" id="searchInput" placeholder="F.I.SH yoki Login qidiring..." class="w-full md:w-80 bg-dark-900/50 border border-white/10 text-white rounded-lg pl-10 pr-4 py-2 outline-none focus:border-brand-500/50 transition-all placeholder-slate-600">
                                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500"></i>
                                </div>
                            </div>
                            
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead class="bg-white/5 text-slate-400 uppercase text-xs font-bold tracking-wider">
                                        <tr>
                                            <th class="px-6 py-4">#</th>
                                            <th class="px-6 py-4">F.I.SH</th>
                                            <th class="px-6 py-4">Login</th>
                                            <th class="px-6 py-4">Ball</th>
                                            <?php if($is_rasch_active): ?>
                                                <th class="px-6 py-4">Daraja</th>
                                                <th class="px-6 py-4">Rasch Score</th>
                                            <?php else: ?>
                                                <th class="px-6 py-4 w-48">Samaradorlik</th>
                                            <?php endif; ?>
                                            <th class="px-6 py-4">Vaqt</th>
                                            <th class="px-6 py-4 text-right">Amallar</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-white/5 text-sm">
                                        <?php 
                                        $rank = ($page - 1) * $results_per_page + 1;
                                        if (count($results) > 0):
                                            foreach ($results as $r): 
                                                $percent = ($r['total_questions'] > 0) ? round(($r['score'] / $r['total_questions']) * 100) : 0;
                                        ?>
                                        <tr class="hover:bg-white/5 transition-colors group">
                                            <td class="px-6 py-4 font-bold text-slate-500"><?= $rank++ ?></td>
                                            <td class="px-6 py-4 font-medium text-white"><?= htmlspecialchars($r['name']) ?></td>
                                            <td class="px-6 py-4">
                                                <span class="bg-white/5 border border-white/10 text-slate-400 px-2 py-1 rounded text-xs font-mono"><?= htmlspecialchars($r['login']) ?></span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="text-xl font-bold text-white"><?= $r['score'] ?></span> 
                                                <span class="text-slate-500 text-xs">/ <?= $r['total_questions'] ?></span>
                                            </td>

                                            <?php if($is_rasch_active): ?>
                                                <td class="px-6 py-4">
                                                    <span class="bg-dark-800 border border-white/10 text-xs px-2 py-1 rounded"><?= $r['grade'] ?? '-' ?></span>
                                                </td>
                                                <td class="px-6 py-4 text-brand-400 font-bold"><?= $r['rasch_score'] ?? '0.0' ?></td>
                                            <?php else: ?>
                                                <td class="px-6 py-4">
                                                    <div class="w-full bg-dark-900 rounded-full h-2 overflow-hidden">
                                                        <div class="bg-gradient-to-r from-brand-500 to-purple-500 h-2 rounded-full transition-all duration-500" style="width: <?= $percent ?>%"></div>
                                                    </div>
                                                    <span class="text-xs text-slate-400 block mt-1"><?= $percent ?>%</span>
                                                </td>
                                            <?php endif; ?>

                                            <td class="px-6 py-4 text-slate-500 text-xs">
                                                <i class="far fa-clock mr-1"></i> <?= date("d.m H:i", strtotime($r['created_at'])) ?>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <form method="POST" id="form_del_<?= $r['id'] ?>">
                                                    <input type="hidden" name="delete_result_id" value="<?= $r['id'] ?>">
                                                    <input type="hidden" name="test_id" value="<?= $test_id ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                                    <button type="button" onclick="confirmDelete(<?= $r['id'] ?>)" class="text-red-400 hover:text-red-300 hover:bg-red-500/10 p-2 rounded-lg transition-colors">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; else: ?>
                                            <tr><td colspan="8" class="px-6 py-8 text-center text-slate-500">Natijalar yo'q.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                            <div class="p-4 border-t border-white/5 flex justify-center gap-2">
                                <?php if($page > 1): ?>
                                    <a href="?test_id=<?= $test_id ?>&page=<?= $page - 1 ?>" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/5 text-slate-400 hover:bg-white/10 hover:text-white transition"><i class="fas fa-chevron-left text-xs"></i></a>
                                <?php endif; ?>
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?test_id=<?= $test_id ?>&page=<?= $i ?>" class="w-8 h-8 flex items-center justify-center rounded-lg text-sm font-bold transition-all <?= ($i == $page) ? 'bg-brand-600 text-white shadow-lg shadow-brand-500/30' : 'bg-white/5 text-slate-400 hover:bg-white/10 hover:text-white' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>
                                <?php if($page < $total_pages): ?>
                                    <a href="?test_id=<?= $test_id ?>&page=<?= $page + 1 ?>" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/5 text-slate-400 hover:bg-white/10 hover:text-white transition"><i class="fas fa-chevron-right text-xs"></i></a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script>
        // Tab Switching Logic
        function switchTab(tab) {
            const adminBtn = document.getElementById('tab-btn-admin');
            const teacherBtn = document.getElementById('tab-btn-teacher');
            const adminGrid = document.getElementById('admin-grid');
            const teacherGrid = document.getElementById('teacher-grid');

            const activeClass = "bg-brand-500 text-white shadow-md";
            const inactiveClass = "text-slate-400 hover:text-white";

            if (tab === 'admin') {
                adminBtn.className = `px-6 py-2.5 rounded-lg text-sm font-bold transition-all duration-200 ${activeClass}`;
                teacherBtn.className = `px-6 py-2.5 rounded-lg text-sm font-bold transition-all duration-200 ${inactiveClass}`;
                adminGrid.classList.remove('hidden');
                teacherGrid.classList.add('hidden');
            } else {
                teacherBtn.className = `px-6 py-2.5 rounded-lg text-sm font-bold transition-all duration-200 ${activeClass}`;
                adminBtn.className = `px-6 py-2.5 rounded-lg text-sm font-bold transition-all duration-200 ${inactiveClass}`;
                teacherGrid.classList.remove('hidden');
                adminGrid.classList.add('hidden');
            }
        }

        // Search Logic
        document.getElementById('searchInput')?.addEventListener('keyup', function() {
            let val = this.value.toLowerCase();
            let rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                if(row.cells.length > 1) {
                    let name = row.cells[1]?.textContent.toLowerCase() || '';
                    let login = row.cells[2]?.textContent.toLowerCase() || '';
                    row.style.display = (name.includes(val) || login.includes(val)) ? '' : 'none';
                }
            });
        });

        // Delete Confirmation
        function confirmDelete(id) {
            Swal.fire({
                title: 'Ishonchingiz komilmi?',
                text: "Bu natijani o'chirib yuborasiz. Bu amalni qaytarib bo'lmaydi!",
                icon: 'warning',
                background: '#151725',
                color: '#e2e8f0',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#334155',
                confirmButtonText: 'Ha, o\'chirish',
                cancelButtonText: 'Yo\'q',
                customClass: { popup: 'glass-panel' }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('form_del_' + id).submit();
                }
            });
        }
    </script>
</body>
</html>