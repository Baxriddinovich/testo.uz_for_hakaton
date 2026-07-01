<?php
session_start();
require 'config.php';

// Auth check
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

// Logout logic
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// CSRF Token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// --- TESTLAR BO'LIMI LOGIKASI ---

// Testni o'chirish
if (isset($_GET['delete_test'])) {
    $stmt = $pdo->prepare("DELETE FROM tests WHERE id = ?");
    $stmt->execute([$_GET['delete_test']]);
    setFlash('success', 'Test muvaffaqiyatli o\'chirildi.');
    header("Location: tests.php");
    exit;
}

// Test yaratish (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_test'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']))
        die("Xatolik: CSRF token mos kelmadi.");
    
    try {
        $stmtSub = $pdo->prepare("SELECT name FROM subjects WHERE id = ?");
        $stmtSub->execute([$_POST['subject_id']]);
        $subject_name = $stmtSub->fetchColumn();

        $title = $subject_name . " | " . $_POST['description'];
        $test_code = rand(100000, 999999);
        $creator_id = $_SESSION['user_id'] ?? 1;
        $is_rasch = isset($_POST['is_rasch']) ? 1 : 0;
        
        $start_time = !empty($_POST['start_time']) ? $_POST['start_time'] : NULL;
        $end_time = !empty($_POST['end_time']) ? $_POST['end_time'] : NULL;

        $sql = "INSERT INTO tests (title, subject_id, description, count_closed, count_open, is_rasch, test_code, duration, start_time, end_time, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $title, $_POST['subject_id'], $_POST['description'], 
            $_POST['count_closed'], $_POST['count_open'], $is_rasch, 
            $test_code, $_POST['duration'], $start_time, $end_time, $creator_id
        ]);
        setFlash('success', 'Test muvaffaqiyatli yaratildi.');
    } catch (PDOException $e) {
        setFlash('error', 'Test yaratishda xatolik: ' . $e->getMessage());
    }
    header("Location: tests.php");
    exit;
}

// --- Testni tahrirlash (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_test'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']))
        die("Xatolik: CSRF token mos kelmadi.");
    
    try {
        $id = $_POST['id'];
        
        // Fan nomini olish (Title yangilanishi uchun)
        $stmtSub = $pdo->prepare("SELECT name FROM subjects WHERE id = ?");
        $stmtSub->execute([$_POST['subject_id']]);
        $subject_name = $stmtSub->fetchColumn();
        
        $title = $subject_name . " | " . $_POST['description'];
        
        $start_time = !empty($_POST['start_time']) ? $_POST['start_time'] : NULL;
        $end_time = !empty($_POST['end_time']) ? $_POST['end_time'] : NULL;
        $is_rasch = isset($_POST['is_rasch']) ? 1 : 0;

        $sql = "UPDATE tests SET 
                title = ?, 
                subject_id = ?, 
                description = ?, 
                count_closed = ?, 
                count_open = ?, 
                is_rasch = ?, 
                duration = ?, 
                start_time = ?, 
                end_time = ? 
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $title, 
            $_POST['subject_id'], 
            $_POST['description'], 
            $_POST['count_closed'], 
            $_POST['count_open'], 
            $is_rasch, 
            $_POST['duration'], 
            $start_time, 
            $end_time, 
            $id
        ]);
        
        setFlash('success', 'Test ma\'lumotlari yangilandi.');
    } catch (PDOException $e) {
        setFlash('error', 'Testni yangilashda xatolik: ' . $e->getMessage());
    }
    header("Location: tests.php");
    exit;
}

 $currentTab = $_GET['tab'] ?? 'admin';
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testlar Boshqaruvi | EduPro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        dark: {
                            900: '#0B0C15', 
                            800: '#151725', 
                            700: '#1F2235', 
                        },
                        brand: {
                            500: '#6366f1', 
                            600: '#4f46e5',
                        }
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
        @keyframes fadeInUp {
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Custom Dark Date Time Picker */
        ::-webkit-calendar-picker-indicator {
            filter: invert(1);
            opacity: 0.6;
            cursor: pointer;
        }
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
                    <a href="tests.php" class="flex items-center gap-4 px-4 py-3 rounded-xl bg-brand-500/10 text-brand-500 border border-brand-500/20 group transition-all duration-200">
                        <i class="fas fa-flask w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Testlar</span>
                        <div class="ml-auto w-1.5 h-1.5 rounded-full bg-brand-500 shadow-[0_0_10px_#6366f1] hidden lg:block"></div>
                    </a>
                    <a href="natijalar.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-chart-pie w-5 text-center text-lg group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium hidden lg:block">Natijalar</span>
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
                    <h2 class="text-2xl font-bold text-white fade-in-up">Testlar Boshqaruvi</h2>
                    <p class="text-sm text-slate-400 fade-in-up delay-100">Testlarni yarating, boshqaring va vaqtni nazorat qiling</p>
                </div>

                <div class="flex items-center gap-6 fade-in-up delay-100">
                    <div class="hidden md:flex items-center bg-dark-800/50 border border-white/10 rounded-full px-4 py-2 focus-within:border-brand-500/50 transition-colors">
                        <i class="fas fa-search text-slate-500 text-sm"></i>
                        <input type="text" placeholder="Qidirish..." class="bg-transparent border-none outline-none text-sm text-white px-3 w-48 placeholder-slate-500">
                    </div>

                    <button class="relative p-2 text-slate-400 hover:text-white transition-colors">
                        <i class="fas fa-bell text-lg"></i>
                        <span class="absolute top-1 right-1 w-2 h-2 bg-brand-500 rounded-full animate-pulse"></span>
                    </button>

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
                
                <?php if (isset($_SESSION['flash'])): ?>
                    <div class="mb-8 p-4 rounded-xl flex items-center gap-3 border <?= $_SESSION['flash']['type'] == 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400' ?> fade-in-up">
                        <i class="fas <?= $_SESSION['flash']['type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                        <span class="font-medium"><?= $_SESSION['flash']['message'] ?></span>
                        <button onclick="this.parentElement.remove()" class="ml-auto hover:opacity-70"><i class="fas fa-times"></i></button>
                    </div>
                    <?php unset($_SESSION['flash']); ?>
                <?php endif; ?>

                <!-- TABS & ACTIONS -->
                <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4 fade-in-up delay-100">
                    <div class="flex gap-2 bg-dark-800/50 border border-white/10 p-1 rounded-xl w-full md:w-auto shadow-lg">
                        <a href="tests.php?tab=admin"
                            class="flex-1 md:flex-none px-6 py-2.5 rounded-lg text-sm font-bold transition-all duration-200 <?= $currentTab == 'admin' ? 'bg-brand-500 text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                            Admin Testlari
                        </a>
                        <a href="tests.php?tab=teacher"
                            class="flex-1 md:flex-none px-6 py-2.5 rounded-lg text-sm font-bold transition-all duration-200 <?= $currentTab == 'teacher' ? 'bg-emerald-600 text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                            O'qituvchi Testlari
                        </a>
                    </div>
                    <button onclick="openModal('addTestModal')"
                        class="bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white px-6 py-2.5 rounded-xl shadow-lg shadow-brand-500/20 transition-all duration-300 flex items-center gap-2 hover:scale-105 active:scale-95 whitespace-nowrap">
                        <i class="fas fa-plus"></i> Yangi Test
                    </button>
                </div>

                <!-- GRID -->
                <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6 fade-in-up delay-200">
                    <?php
                    if ($currentTab == 'admin') {
                        $sql = "SELECT t.*, u.name as author_name FROM tests t LEFT JOIN users u ON t.created_by = u.id WHERE u.role = 'admin' OR t.created_by IS NULL ORDER BY t.id DESC";
                    } else {
                        $sql = "SELECT t.*, u.name as author_name FROM tests t JOIN users u ON t.created_by = u.id WHERE u.role = 'teacher' ORDER BY t.id DESC";
                    }
                    
                    $stmt = $pdo->query($sql);
                    $hasTests = false;
                    while ($t = $stmt->fetch()):
                        $hasTests = true;
                    ?>
                        <div class="glass-panel rounded-2xl p-6 relative group border border-white/5 hover:border-brand-500/30 transition-all duration-300 glow-box flex flex-col justify-between h-full">
                            <div>
                                <div class="flex justify-between items-start mb-4">
                                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center text-white text-lg shadow-lg shadow-brand-500/20">
                                        <i class="fas fa-file-signature"></i>
                                    </div>
                                    <?php if ($t['is_rasch']): ?>
                                        <span class="bg-yellow-500/20 text-yellow-400 text-[10px] font-bold px-2 py-1 rounded border border-yellow-500/20 whitespace-nowrap">
                                            RASCH MODE
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h3 class="font-bold text-lg text-white mb-2 leading-snug" title="<?= htmlspecialchars($t['title']) ?>">
                                    <?= htmlspecialchars($t['title']) ?>
                                </h3>
                                
                                <div class="flex flex-wrap gap-3 mb-4 text-xs text-slate-400 font-mono">
                                    <span class="bg-white/5 px-2 py-1 rounded border border-white/5">#<?= $t['test_code'] ?></span>
                                    <span class="flex items-center gap-1 text-blue-400"><i class="far fa-clock"></i> <?= $t['duration'] ?> d.</span>
                                    <span class="flex items-center gap-1 text-purple-400"><i class="fas fa-layer-group"></i> <?= $t['count_closed'] ?>/<?= $t['count_open'] ?></span>
                                </div>

                                <?php if (!empty($t['start_time'])): ?>
                                    <div class="text-xs text-emerald-400 mb-1 flex items-center gap-2 bg-emerald-500/5 p-1.5 rounded border border-emerald-500/10">
                                        <i class="far fa-play-circle"></i> Boshlanish: <?= date('d.m.Y H:i', strtotime($t['start_time'])) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($t['end_time'])): ?>
                                    <div class="text-xs text-red-400 mb-1 flex items-center gap-2 bg-red-500/5 p-1.5 rounded border border-red-500/10">
                                        <i class="far fa-stop-circle"></i> Tugash: <?= date('d.m.Y H:i', strtotime($t['end_time'])) ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="mt-4 pt-4 border-t border-white/5 flex justify-between items-center">
                                    <div class="text-sm text-slate-500">
                                        Muallif: <span class="text-slate-300 font-medium"><?= htmlspecialchars($t['author_name'] ?? 'System') ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 flex gap-2 justify-end">
                                <button onclick='openEditModal(<?= htmlspecialchars(json_encode($t)) ?>)'
                                    class="w-9 h-9 rounded-lg bg-amber-500/10 text-amber-500 hover:bg-amber-500 hover:text-white border border-amber-500/20 transition-all duration-200 flex items-center justify-center" title="Tahrirlash">
                                    <i class="fas fa-pen text-xs"></i>
                                </button>
                                <a href="test.php?id=<?= $t['id'] ?>"
                                    class="w-9 h-9 rounded-lg bg-blue-500/10 text-blue-500 hover:bg-blue-500 hover:text-white border border-blue-500/20 transition-all duration-200 flex items-center justify-center" title="Savollar">
                                    <i class="fas fa-list text-xs"></i>
                                </a>
                                <button onclick="deleteItem('?delete_test=<?= $t['id'] ?>', 'Test')"
                                    class="w-9 h-9 rounded-lg bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white border border-red-500/20 transition-all duration-200 flex items-center justify-center" title="O'chirish">
                                    <i class="fas fa-trash text-xs"></i>
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>

                    <?php if (!$hasTests): ?>
                        <div class="col-span-full py-16 flex flex-col items-center justify-center text-slate-500 border-2 border-dashed border-white/10 rounded-2xl bg-white/[0.02]">
                            <i class="fas fa-folder-open text-4xl mb-4 text-white/10"></i>
                            <p class="font-medium text-slate-400">Testlar topilmadi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- MODAL: ADD TEST -->
    <div id="modalOverlay" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4 transition-opacity duration-300 opacity-0">
        
        <!-- YANGI TEST YARATISH MODALI -->
        <div id="addTestModal" class="bg-dark-800 border border-white/10 rounded-2xl shadow-2xl w-full max-w-2xl hidden transform transition-all scale-95 opacity-0">
            <form method="POST" class="flex flex-col max-h-[90vh]">
                <div class="p-6 border-b border-white/5 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <i class="fas fa-plus-circle text-brand-500"></i> Yangi Test Yaratish
                    </h3>
                    <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                </div>
                <div class="p-6 overflow-y-auto space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="create_test" value="1">
                    <?= generateFormFields() ?>
                </div>
                <div class="p-6 border-t border-white/5 flex justify-end gap-3 bg-dark-900/50 rounded-b-2xl">
                    <button type="button" onclick="closeModal()" class="px-5 py-2.5 text-slate-400 hover:text-white hover:bg-white/5 rounded-lg transition font-medium">Bekor qilish</button>
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white rounded-lg shadow-lg shadow-brand-500/25 transition-all font-medium flex items-center gap-2"><i class="fas fa-save"></i> Yaratish</button>
                </div>
            </form>
        </div>

        <!-- TESTNI TAHRIRLASH MODALI -->
        <div id="editTestModal" class="bg-dark-800 border border-white/10 rounded-2xl shadow-2xl w-full max-w-2xl hidden transform transition-all scale-95 opacity-0">
            <form method="POST" class="flex flex-col max-h-[90vh]">
                <div class="p-6 border-b border-white/5 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <i class="fas fa-edit text-amber-500"></i> Testni Tahrirlash
                    </h3>
                    <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                </div>
                <div class="p-6 overflow-y-auto space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="edit_test" value="1">
                    <input type="hidden" name="id" id="edit_id">
                    <?= generateFormFields('edit_') ?>
                </div>
                <div class="p-6 border-t border-white/5 flex justify-end gap-3 bg-dark-900/50 rounded-b-2xl">
                    <button type="button" onclick="closeModal()" class="px-5 py-2.5 text-slate-400 hover:text-white hover:bg-white/5 rounded-lg transition font-medium">Bekor qilish</button>
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-amber-600 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-white rounded-lg shadow-lg shadow-amber-500/25 transition-all font-medium flex items-center gap-2"><i class="fas fa-edit"></i> Yangilash</button>
                </div>
            </form>
        </div>
    </div>

    <!-- PHP Helper for Form Fields (Dark Mode Version) -->
    <?php
    function generateFormFields($prefix = '') {
        global $pdo;
        ob_start();
    ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Fan <span class="text-red-500">*</span></label>
                <select name="<?= $prefix ?>subject_id" id="<?= $prefix ?>subject_id"
                    class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:ring-1 focus:ring-brand-500 outline-none appearance-none cursor-pointer">
                    <option value="">Tanlang...</option>
                    <?php 
                    try {
                        $subs = $pdo->query("SELECT * FROM subjects ORDER BY name ASC");
                        foreach ($subs as $s): ?>
                            <option value="<?= $s['id'] ?>" class="bg-dark-800 text-white"><?= htmlspecialchars($s['name']) ?></option>
                        <?php endforeach; 
                    } catch (PDOException $e) {
                        echo '<option disabled class="text-red-400">Fanlarni yuklab bo\'lmadi</option>';
                    }
                    ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Variant nomi <span class="text-red-500">*</span></label>
                <input type="text" name="<?= $prefix ?>description" id="<?= $prefix ?>description"
                    class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:ring-1 focus:ring-brand-500 outline-none placeholder-slate-600" placeholder="Masalan: Variant A" required>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="p-4 border border-blue-500/20 bg-blue-500/5 rounded-lg">
                <label class="block text-sm font-bold text-blue-400 mb-2">Yopiq testlar (Test)</label>
                <div class="flex items-center gap-2">
                    <input type="number" name="<?= $prefix ?>count_closed" id="<?= $prefix ?>count_closed"
                        class="w-full bg-dark-900 border border-white/10 text-white rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="0" min="0" required>
                    <span class="text-blue-400 font-medium">ta</span>
                </div>
            </div>
            <div class="p-4 border border-red-500/20 bg-red-500/5 rounded-lg">
                <label class="block text-sm font-bold text-red-400 mb-2">Ochiq testlar (Savol)</label>
                <div class="flex items-center gap-2">
                    <input type="number" name="<?= $prefix ?>count_open" id="<?= $prefix ?>count_open"
                        class="w-full bg-dark-900 border border-white/10 text-white rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500" placeholder="0" min="0" required>
                    <span class="text-red-400 font-medium">ta</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2">
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Davomiylik (daqiqa) <span class="text-red-500">*</span></label>
                <input type="number" name="<?= $prefix ?>duration" id="<?= $prefix ?>duration"
                    class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:ring-1 focus:ring-brand-500 outline-none" value="120" min="1" required>
            </div>
        </div>

        <!-- Vaqtlar qismi -->
        <div class="col-span-1 md:col-span-2 mt-4 pt-4 border-t border-white/5">
            <h4 class="text-sm font-bold text-slate-300 mb-3 flex items-center gap-2">
                <i class="far fa-calendar-alt text-brand-500"></i> Test vaqti
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Boshlanish vaqti</label>
                    <input type="datetime-local" name="<?= $prefix ?>start_time" id="<?= $prefix ?>start_time"
                        class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500 outline-none text-sm [color-scheme:dark]">
                    <p class="text-[10px] text-slate-500 mt-1">Bo'sh qoldirilsa, cheklanmaydi</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tugash vaqti</label>
                    <input type="datetime-local" name="<?= $prefix ?>end_time" id="<?= $prefix ?>end_time"
                        class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-3 py-2 focus:ring-2 focus:ring-red-500 outline-none text-sm [color-scheme:dark]">
                    <p class="text-[10px] text-slate-500 mt-1">Bo'sh qoldirilsa, cheklanmaydi</p>
                </div>
            </div>
        </div>

        <div class="flex items-center pt-6">
            <label class="flex items-center cursor-pointer">
                <div class="relative">
                    <input type="checkbox" name="<?= $prefix ?>is_rasch" id="<?= $prefix ?>is_rasch" class="sr-only peer">
                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-brand-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-600"></div>
                </div>
                <div class="ml-3 text-sm font-medium text-slate-300">
                    Rasch Modeli <span class="text-xs text-slate-500 block">(Murakkab ball tizimi)</span>
                </div>
            </label>
        </div>
    <?php
        return ob_get_clean();
    }
    ?>

    <script>
        const modalOverlay = document.getElementById('modalOverlay');

        function openModal(id) {
            modalOverlay.classList.remove('hidden');
            void modalOverlay.offsetWidth; 
            modalOverlay.classList.remove('opacity-0');
            
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            void modal.offsetWidth;
            modal.classList.remove('scale-95', 'opacity-0');
        }

        function closeModal() {
            modalOverlay.classList.add('opacity-0');
            document.querySelectorAll('#modalOverlay > div').forEach(div => {
                div.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    div.classList.add('hidden');
                }, 200);
            });
            setTimeout(() => {
                modalOverlay.classList.add('hidden');
            }, 200);
        }

        modalOverlay.addEventListener('click', function(e) {
            if (e.target === modalOverlay) closeModal();
        });

        function deleteItem(url, type) {
            Swal.fire({
                title: 'Ishonchingiz komilmi?',
                text: `"${type}" o'chirilsa, unga bog'liq barcha ma'lumotlar ham o'chib ketadi!`,
                icon: 'warning',
                background: '#151725',
                color: '#e2e8f0',
                showCancelButton: true,
                confirmButtonColor: '#6366f1',
                cancelButtonColor: '#334155',
                confirmButtonText: 'Ha, o\'chirish',
                cancelButtonText: 'Yo\'q, bekor qilish',
                customClass: {
                    popup: 'glass-panel'
                }
            }).then((result) => {
                if (result.isConfirmed) window.location.href = url;
            });
        }

        function openEditModal(t) {
            document.querySelectorAll('#modalOverlay > div').forEach(div => div.classList.add('hidden'));
            document.getElementById('editTestModal').classList.remove('hidden');
            modalOverlay.classList.remove('hidden');
            void modalOverlay.offsetWidth;
            modalOverlay.classList.remove('opacity-0');
            document.getElementById('editTestModal').classList.remove('scale-95', 'opacity-0');

            document.getElementById('edit_id').value = t.id;
            document.getElementById('edit_subject_id').value = t.subject_id;
            document.getElementById('edit_description').value = t.description;
            document.getElementById('edit_count_closed').value = t.count_closed;
            document.getElementById('edit_count_open').value = t.count_open;
            document.getElementById('edit_duration').value = t.duration;
            document.getElementById('edit_is_rasch').checked = (t.is_rasch == 1);

            function formatDateTime(sqlDate) {
                if (!sqlDate) return '';
                return sqlDate.replace(' ', 'T').substring(0, 16);
            }

            document.getElementById('edit_start_time').value = formatDateTime(t.start_time);
            document.getElementById('edit_end_time').value = formatDateTime(t.end_time);
        }
    </script>
</body>
</html>