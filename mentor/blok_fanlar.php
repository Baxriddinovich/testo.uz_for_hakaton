<?php
/**
 * Blok Test - Fanlar Boshqaruvi (Versiya 2.0 - Limit siz)
 * Dizayn: Dashboard bilan mos, cheklovsiz hisoblagich.
 */

// 1. Sessiya va Bazaga ulanish
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../admin/config.php';

date_default_timezone_set('Asia/Tashkent');

// 2. XAVFSIZLIK TEKSHIRUVI
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['user_login'] !== 'Rayow_40770') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// 3. Chiqish (Logout)
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

 $admin_name = $_SESSION['admin_name'] ?? 'Admin';
 $message = '';
 $message_type = '';

// 4. Fan qo'shish logikasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_fan'])) {
    $nomi = trim($_POST['fan_nomi'] ?? '');
    $turi = $_POST['fan_turi'] ?? 'asosiy';
    $ball = floatval($_POST['fan_ball'] ?? 2.1);
    
    if (!empty($nomi)) {
        try {
            $check = $pdo->prepare("SELECT id FROM fanlar WHERE nomi = ?");
            $check->execute([$nomi]);
            if ($check->fetch()) {
                $message = 'Bu fan allaqachon mavjud!';
                $message_type = 'error';
            } else {
                $insert = $pdo->prepare("INSERT INTO fanlar (nomi, turi, ball_koeffitsient, status) VALUES (?, ?, ?, 1)");
                $insert->execute([$nomi, $turi, $ball]);
                $message = 'Fan muvaffaqiyatli qo\'shildi!';
                $message_type = 'success';
            }
        } catch (PDOException $e) {
            $message = 'Xatolik yuz berdi: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// 5. Fan o'chirish
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $pdo->prepare("UPDATE fanlar SET status = 0 WHERE id = ?")->execute([$id]);
        header("Location: blok_fanlar.php?msg=deleted");
        exit;
    } catch (PDOException $e) {
        $message = 'O\'chirishda xatolik!';
        $message_type = 'error';
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $message = 'Fan muvaffaqiyatli o\'chirildi!';
    $message_type = 'success';
}

// 6. Fanlarni olish
 $fanlar = $pdo->query("
    SELECT f.*, 
           (SELECT COUNT(*) FROM savollar s WHERE s.fan_id = f.id AND s.status = 1) as savollar_soni
    FROM fanlar f 
    WHERE f.status = 1 
    ORDER BY f.turi DESC, f.nomi
")->fetchAll(PDO::FETCH_ASSOC);

// Statistika
 $stats = [
    'total' => count($fanlar),
    'asosiy' => 0,
    'majburiy' => 0,
    'yetarli' => 0
];

foreach ($fanlar as $f) {
    if ($f['turi'] === 'asosiy') $stats['asosiy']++;
    else $stats['majburiy']++;
    // Statistika uchun limit kerak bo'lishi mumkin, lekin ko'rsatmaslik shart
    // Shunga qaramay, "To'liq tayyor" statistikasini hisoblab chiqamiz (admin uchun ma'lumot sifatida)
    $min = $f['turi'] === 'asosiy' ? 30 : 10;
    if ($f['savollar_soni'] >= $min) $stats['yetarli']++;
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fanlar Boshqaruvi | Blok Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        primary: { 50: '#eff6ff', 100: '#dbeafe', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8' },
                        dark: { 900: '#0f172a', 800: '#1e293b', 700: '#334155' },
                    },
                    boxShadow: {
                        'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.05)',
                        'glow': '0 0 15px rgba(59, 130, 246, 0.5)'
                    }
                }
            }
        }
    </script>

    <style>
        body { background-color: #f8fafc; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .sidebar-transition { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.5s ease-out forwards; }
    </style>
</head>

<body class="text-slate-800 font-sans antialiased overflow-hidden">

    <div class="flex h-screen w-full relative">

        <!-- MOBILE OVERLAY -->
        <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-20 hidden lg:hidden backdrop-blur-sm transition-opacity opacity-0"></div>

        <!-- SIDEBAR -->
        <aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-30 w-72 bg-dark-900 text-white transform -translate-x-full lg:translate-x-0 sidebar-transition shadow-2xl lg:shadow-none flex flex-col h-full border-r border-slate-700/50">
            <div class="h-20 flex items-center px-8 border-b border-slate-700/50 bg-dark-900">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-glow">
                        <i class="fas fa-layer-group text-white text-lg"></i>
                    </div>
                    <div>
                        <h1 class="font-bold text-lg tracking-tight text-white">Blok Test</h1>
                        <span class="text-[10px] font-medium text-slate-400 bg-slate-800 px-2 py-0.5 rounded-full border border-slate-700">Admin v2.0</span>
                    </div>
                </div>
            </div>

            <nav class="flex-1 px-4 py-6 overflow-y-auto space-y-8">
                <div>
                    <p class="px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Boshqaruv</p>
                    <ul class="space-y-1">
                        <li>
                            <!-- Tuzatildi: dashboard.php -->
                            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-all group">
                                <i class="fas fa-chart-pie w-5 text-center group-hover:text-blue-400 transition-colors"></i>
                                <span class="font-medium text-sm">Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="blok_fanlar.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-blue-600 text-white shadow-lg shadow-blue-900/20 group transition-all">
                                <i class="fas fa-book-open w-5 text-center"></i>
                                <span class="font-medium text-sm">Fanlar</span>
                            </a>
                        </li>
                        <li>
                            <a href="blok_savollar.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-all group">
                                <i class="fas fa-question-circle w-5 text-center group-hover:text-purple-400 transition-colors"></i>
                                <span class="font-medium text-sm">Savollar Bazasi</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="p-4 border-t border-slate-700/50 bg-slate-900/50">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($admin_name) ?>&background=3b82f6&color=fff" class="w-10 h-10 rounded-full border-2 border-slate-600" alt="Admin">
                            <span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-slate-900 rounded-full"></span>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-white leading-tight"><?= htmlspecialchars($admin_name) ?></p>
                            <p class="text-xs text-slate-400">Super Admin</p>
                        </div>
                    </div>
                    <button onclick="confirmLogout()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-red-500/10 hover:text-red-500 transition-all">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </div>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <div class="flex-1 flex flex-col h-full overflow-hidden w-full">
            
            <!-- HEADER -->
            <header class="glass h-20 border-b border-slate-200 sticky top-0 z-10 px-6 lg:px-10 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <button onclick="toggleSidebar()" class="lg:hidden w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-50 shadow-sm">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">Fanlar Boshqaruvi</h2>
                        <p class="text-xs text-slate-500 font-medium">Test tarkibidagi fanlarni boshqarish</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Tuzatildi: dashboard.php -->
                    <a href="dashboard.php" class="hidden sm:flex items-center gap-2 px-4 py-2 rounded-lg bg-white border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-sm">
                        <i class="fas fa-arrow-left"></i> Orqaga
                    </a>
                </div>
            </header>

            <!-- SCROLLABLE CONTENT -->
            <main class="flex-1 overflow-y-auto p-6 lg:p-10 scroll-smooth">
                <div class="max-w-7xl mx-auto space-y-8">

                    <!-- STATISTICS GRID -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 animate-fade-in">
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-soft hover:shadow-md transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-slate-50 text-slate-600 flex items-center justify-center text-xl">
                                    <i class="fas fa-list"></i>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold text-slate-800"><?= $stats['total'] ?></p>
                                    <p class="text-xs text-slate-500 font-medium">Jami Fanlar</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-soft hover:shadow-md transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                                    <i class="fas fa-star"></i>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold text-slate-800"><?= $stats['asosiy'] ?></p>
                                    <p class="text-xs text-slate-500 font-medium">Asosiy Fanlar</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-soft hover:shadow-md transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                                    <i class="fas fa-bookmark"></i>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold text-slate-800"><?= $stats['majburiy'] ?></p>
                                    <p class="text-xs text-slate-500 font-medium">Qo'shimcha Fanlar</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-soft hover:shadow-md transition-all">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                                    <i class="fas fa-check-double"></i>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold text-slate-800"><?= $stats['yetarli'] ?></p>
                                    <p class="text-xs text-slate-500 font-medium">To'liq Tayyor</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        
                        <!-- LEFT: ADD SUBJECT FORM -->
                        <div class="lg:col-span-1">
                            <div class="bg-white rounded-2xl border border-slate-100 shadow-soft sticky top-24 overflow-hidden">
                                <div class="p-6 border-b border-slate-100 bg-slate-50/50">
                                    <h3 class="font-bold text-slate-800 flex items-center gap-2 text-lg">
                                        <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-sm"><i class="fas fa-plus"></i></span>
                                        Yangi Fan Qo'shish
                                    </h3>
                                </div>
                                <div class="p-6">
                                    <form method="POST" class="space-y-5">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Fan Nomi</label>
                                            <input type="text" name="fan_nomi" class="w-full border border-slate-200 rounded-xl py-3 px-4 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all" placeholder="Masalan: Ona tili" required>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Fan Turi</label>
                                            <div class="relative">
                                                <select name="fan_turi" class="w-full border border-slate-200 rounded-xl py-3 px-4 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all bg-white appearance-none">
                                                    <option value="asosiy">Asosiy Fan</option>
                                                    <option value="majburiy">Majburiy Fan</option>
                                                </select>
                                                <i class="fas fa-chevron-down absolute right-4 top-1/2 transform -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Ball Koeffitsienti</label>
                                            <input type="number" name="fan_ball" step="0.1" value="2.1" class="w-full border border-slate-200 rounded-xl py-3 px-4 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all" required>
                                            <p class="text-xs text-slate-400 mt-2 flex items-center gap-1"><i class="fas fa-info-circle"></i> Majburiy uchun 1.1, Asosiy uchun 2.1</p>
                                        </div>
                                        <button type="submit" name="add_fan" class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold py-3.5 rounded-xl text-sm transition-all shadow-lg shadow-blue-500/20 active:scale-[0.98]">
                                            <i class="fas fa-save mr-2"></i> Saqlash
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- RIGHT: SUBJECTS LIST TABLE -->
                        <div class="lg:col-span-2">
                            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                                <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                                    <div>
                                        <h3 class="font-bold text-slate-800 text-lg">Fanlar Ro'yxati</h3>
                                        <p class="text-xs text-slate-500 mt-0.5">Jami <?= count($fanlar) ?> ta fan mavjud</p>
                                    </div>
                                    <div class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-400">
                                        <i class="fas fa-filter"></i>
                                    </div>
                                </div>
                                
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm text-left">
                                        <thead class="bg-slate-50 text-slate-500 font-bold text-xs uppercase border-b border-slate-100 sticky top-0 z-10">
                                            <tr>
                                                <th class="px-6 py-4">#</th>
                                                <th class="px-6 py-4">Fan Nomi</th>
                                                <th class="px-6 py-4 text-center">Turi</th>
                                                <th class="px-6 py-4 text-right">Koeff.</th>
                                                <!-- Boshlandi: Savollar (Limit yo'q) -->
                                                <th class="px-6 py-4 text-center">Savollar</th>
                                                <th class="px-6 py-4 text-center">Amallar</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-50">
                                            <?php foreach ($fanlar as $i => $fan): ?>
                                            <tr class="hover:bg-slate-50/80 transition-colors group">
                                                <td class="px-6 py-4 text-slate-400 font-mono text-xs"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></td>
                                                <td class="px-6 py-4">
                                                    <span class="font-semibold text-slate-800"><?= htmlspecialchars($fan['nomi']) ?></span>
                                                </td>
                                                <td class="px-6 py-4 text-center">
                                                    <span class="px-3 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wide border
                                                        <?= $fan['turi'] === 'asosiy' ? 'bg-blue-50 text-blue-600 border-blue-100' : 'bg-purple-50 text-purple-600 border-purple-100' ?>">
                                                        <?= $fan['turi'] === 'asosiy' ? 'Asosiy' : 'Majburiy' ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 text-right font-mono text-slate-600 font-medium"><?= $fan['ball_koeffitsient'] ?></td>
                                                
                                                <!-- Savollar (Limit ko'rsatilmaydi, faqat son) -->
                                                <td class="px-6 py-4 text-center">
                                                    <span class="inline-flex items-center justify-center w-12 h-10 rounded-xl bg-slate-50 text-slate-700 font-bold border border-slate-200 text-sm shadow-sm hover:border-blue-300 transition-colors">
                                                        <?= $fan['savollar_soni'] ?>
                                                    </span>
                                                </td>
                                                
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center justify-center gap-2">
                                                        <a href="blok_savollar.php?fan=<?= $fan['id'] ?>" class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-400 hover:text-blue-600 hover:border-blue-200 hover:bg-blue-50 flex items-center justify-center transition-all" title="Savollarni ko'rish">
                                                            <i class="fas fa-eye text-xs"></i>
                                                        </a>
                                                        <a href="?delete=<?= $fan['id'] ?>" onclick="return confirm('Rostdan ham bu fanni o\'chirmoqchimisiz? Bu amal ortga qaytarilmaydi.')" class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-400 hover:text-red-600 hover:border-red-200 hover:bg-red-50 flex items-center justify-center transition-all" title="O'chirish">
                                                            <i class="fas fa-trash-alt text-xs"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php if (empty($fanlar)): ?>
                                            <tr>
                                                <td colspan="6" class="p-12 text-center text-slate-400">
                                                    <div class="flex flex-col items-center">
                                                        <i class="fas fa-inbox text-4xl mb-3 opacity-20"></i>
                                                        <span class="text-sm font-medium">Fanlar topilmadi</span>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- TOAST NOTIFICATION CONTAINER -->
    <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2"></div>

    <!-- JAVASCRIPT LOGIC -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                setTimeout(() => overlay.classList.remove('opacity-0'), 10);
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('opacity-0');
                setTimeout(() => overlay.classList.add('hidden'), 300);
            }
        }

        function confirmLogout() {
            if(confirm("Tizimdan chiqishni tasdiqlaysizmi?")) {
                window.location.href = "?action=logout";
            }
        }

        function showNotification(message, type = 'info') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            
            let bgClass, icon;
            if (type === 'success') {
                bgClass = 'bg-emerald-500';
                icon = 'fa-check-circle';
            } else if (type === 'error') {
                bgClass = 'bg-red-500';
                icon = 'fa-exclamation-circle';
            } else {
                bgClass = 'bg-slate-800';
                icon = 'fa-info-circle';
            }

            toast.className = `${bgClass} text-white px-6 py-4 rounded-xl shadow-lg shadow-slate-300/50 flex items-center gap-3 transform translate-y-10 opacity-0 transition-all duration-300 min-w-[300px]`;
            toast.innerHTML = `
                <i class="fas ${icon} text-lg"></i>
                <div class="flex-1">
                    <span class="font-bold text-sm block leading-tight">${message}</span>
                </div>
            `;

            container.appendChild(toast);

            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-10', 'opacity-0');
            });

            setTimeout(() => {
                toast.classList.add('translate-y-10', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        window.addEventListener('resize', () => {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            if (window.innerWidth >= 1024) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.add('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        });

        <?php if ($message): ?>
            showNotification("<?= addslashes($message) ?>", "<?= $message_type ?>");
        <?php endif; ?>
    </script>
</body>
</html>