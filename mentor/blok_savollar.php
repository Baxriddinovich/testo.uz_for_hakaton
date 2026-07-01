<?php
/**
 * Blok Test - Savollar Ro'yxati (Versiya 2.0)
 * Dizayn: Dashboard va Fanlar bilan moslashtirilgan.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../admin/config.php';

// 1. Xavfsizlik
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['user_login'] !== 'Rayow_40770') {
    header("Location: index.php"); exit;
}

 $admin_name = $_SESSION['admin_name'] ?? 'Admin';

// 2. O'chirish logikasi
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("UPDATE savollar SET status = 0 WHERE id = ?")->execute([$id]);
    header("Location: blok_savollar.php?msg=deleted"); exit;
}

// 3. Filtrlash
 $filter_fan = intval($_GET['fan'] ?? 0);
 $where = "WHERE s.status = 1";
if ($filter_fan > 0) $where .= " AND s.fan_id = $filter_fan";

// 4. Savollarni olish
 $savollar = $pdo->query("SELECT s.*, f.nomi as fan_nomi FROM savollar s JOIN fanlar f ON s.fan_id = f.id $where ORDER BY s.id DESC")->fetchAll(PDO::FETCH_ASSOC);

// 5. Variantlarni yuklash
 $variantlar = [];
if (!empty($savollar)) {
    $s_ids = implode(',', array_column($savollar, 'id'));
    // Xavfsizlik uchun $s_ids bo'sh bo'lishini tekshiramiz
    if (!empty($s_ids)) {
        $v_data = $pdo->query("SELECT * FROM variantlar WHERE savol_id IN ($s_ids)")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($v_data as $v) $variantlar[$v['savol_id']][] = $v;
    }
}

 $fanlar = $pdo->query("SELECT id, nomi FROM fanlar WHERE status = 1")->fetchAll(PDO::FETCH_ASSOC);

// Xabar olish
 $message = '';
 $message_type = '';
if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $message = 'Savol muvaffaqiyatli o\'chirildi!';
    $message_type = 'success';
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Savollar Bazasi | Blok Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js" async></script>
    
    <!-- Tailwind Config -->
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

        <!-- SIDEBAR (Bir xil Dashboard bilan) -->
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
                            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-all group">
                                <i class="fas fa-chart-pie w-5 text-center group-hover:text-blue-400 transition-colors"></i>
                                <span class="font-medium text-sm">Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="blok_fanlar.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-all group">
                                <i class="fas fa-book-open w-5 text-center group-hover:text-blue-400 transition-colors"></i>
                                <span class="font-medium text-sm">Fanlar</span>
                            </a>
                        </li>
                        <li>
                            <a href="blok_savollar.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-blue-600 text-white shadow-lg shadow-blue-900/20 group transition-all">
                                <i class="fas fa-question-circle w-5 text-center"></i>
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
                        <h2 class="text-xl font-bold text-slate-800">Savollar Bazasi</h2>
                        <p class="text-xs text-slate-500 font-medium">Jami: <?= count($savollar) ?> ta savol</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <a href="blok_dashboard.php" class="hidden sm:flex items-center gap-2 px-4 py-2 rounded-lg bg-white border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-sm">
                        <i class="fas fa-arrow-left"></i> Orqaga
                    </a>
                </div>
            </header>

            <!-- SCROLLABLE CONTENT -->
            <main class="flex-1 overflow-y-auto p-6 lg:p-10 scroll-smooth">
                <div class="max-w-6xl mx-auto space-y-8">

                    <!-- TOOLBAR -->
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 animate-fade-in">
                        <!-- Filter -->
                        <div class="w-full sm:w-64 relative group">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-filter text-slate-400 group-hover:text-blue-500 transition-colors"></i>
                            </div>
                            <select onchange="location.href='?fan='+this.value" class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all appearance-none cursor-pointer hover:border-blue-300 shadow-sm">
                                <option value="0">Barcha fanlar</option>
                                <?php foreach($fanlar as $f): ?>
                                    <option value="<?= $f['id'] ?>" <?= $filter_fan == $f['id'] ? 'selected':'' ?>><?= $f['nomi'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                            </div>
                        </div>

                        <!-- Add Button -->
                        <a href="blok_savol_qoshish.php" class="w-full sm:w-auto flex items-center justify-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-6 py-3 rounded-xl font-bold text-sm transition-all shadow-lg shadow-blue-500/20 active:scale-[0.98]">
                            <i class="fas fa-plus"></i> Yangi Savol
                        </a>
                    </div>

                    <!-- LIST -->
                    <?php if (!empty($savollar)): ?>
                        <div class="space-y-6">
                            <?php foreach($savollar as $s): 
                                // Qiyinlik rangini belgilash
                                $diffColor = 'text-slate-600 bg-slate-100 border-slate-200';
                                $diffLabel = 'Noma\'lum';
                                if($s['qiyinlik'] == 'oson') { $diffColor = 'text-emerald-700 bg-emerald-50 border-emerald-200'; $diffLabel = 'Oson'; }
                                elseif($s['qiyinlik'] == 'orta') { $diffColor = 'text-amber-700 bg-amber-50 border-amber-200'; $diffLabel = 'O\'rtacha'; }
                                elseif($s['qiyinlik'] == 'qiyin') { $diffColor = 'text-rose-700 bg-rose-50 border-rose-200'; $diffLabel = 'Qiyin'; }
                            ?>
                            <div class="bg-white rounded-2xl border border-slate-100 shadow-soft hover:shadow-md transition-all animate-fade-in group">
                                
                                <!-- Card Header -->
                                <div class="p-5 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl flex justify-between items-center">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span class="px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold uppercase tracking-wide border border-indigo-100">
                                            <?= $s['fan_nomi'] ?>
                                        </span>
                                        <span class="px-3 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wide border <?= $diffColor ?>">
                                            <?= $diffLabel ?>
                                        </span>
                                        <span class="text-xs text-slate-400 font-mono ml-2">ID: #<?= $s['id'] ?></span>
                                    </div>
                                    <a href="?delete=<?= $s['id'] ?>" onclick="return confirm('Rostdan ham bu savolni o\'chirmoqchimisiz?')" class="w-9 h-9 rounded-lg flex items-center justify-center text-slate-400 hover:bg-red-50 hover:text-red-500 transition-all" title="O'chirish">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>

                                <!-- Card Body -->
                                <div class="p-6">
                                    <!-- Savol Matni -->
                                    <div class="text-lg font-semibold text-slate-800 mb-4 leading-relaxed">
                                        <?= nl2br(htmlspecialchars($s['savol_matni'])) ?>
                                    </div>
                                    
                                    <!-- Savol Rasmi -->
                                    <?php if($s['rasm']): ?>
                                        <div class="mb-5 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 p-2">
                                            <img src="../uploads/savollar/<?= $s['rasm'] ?>" class="max-h-64 w-full object-contain rounded-lg mx-auto">
                                        </div>
                                    <?php endif; ?>

                                    <!-- Variantlar -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-6">
                                        <?php 
                                            // Variantlar mavjudligini tekshirish
                                            $current_variants = isset($variantlar[$s['id']]) ? $variantlar[$s['id']] : [];
                                            foreach($current_variants as $v): 
                                                $is_correct = $v['togrimi'] == 1;
                                                // Variant stili
                                                $v_class = $is_correct 
                                                    ? 'bg-emerald-50 border-emerald-200 ring-1 ring-emerald-200' 
                                                    : 'bg-white border-slate-200 hover:bg-slate-50';
                                                $text_class = $is_correct ? 'text-emerald-900' : 'text-slate-700';
                                                $badge_class = $is_correct ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500';
                                        ?>
                                        <div class="p-4 rounded-xl border <?= $v_class ?> flex items-start gap-3 transition-all">
                                            <span class="w-7 h-7 rounded-md flex-shrink-0 flex items-center justify-center text-xs font-bold uppercase mt-0.5 <?= $badge_class ?>">
                                                <?= $v['variant_harf'] ?>
                                            </span>
                                            <div class="flex-1 text-sm <?= $text_class ?> font-medium">
                                                <?= nl2br(htmlspecialchars($v['variant_matni'])) ?>
                                                <?php if($v['rasm']): ?>
                                                    <div class="mt-2 rounded-lg overflow-hidden border border-slate-200 inline-block bg-white">
                                                        <img src="../uploads/variantlar/<?= $v['rasm'] ?>" class="h-20 w-auto object-contain">
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <?php if($is_correct): ?>
                                                <i class="fas fa-check-circle text-emerald-500 mt-1 text-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php if(empty($current_variants)): ?>
                                            <div class="col-span-full text-center py-4 text-slate-400 text-sm italic">
                                                Variantlar kiritilmagan
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- Empty State -->
                        <div class="flex flex-col items-center justify-center py-20 animate-fade-in">
                            <div class="w-24 h-24 rounded-full bg-slate-50 flex items-center justify-center mb-4">
                                <i class="fas fa-clipboard-question text-4xl text-slate-300"></i>
                            </div>
                            <h3 class="text-lg font-bold text-slate-700 mb-2">Savollar topilmadi</h3>
                            <p class="text-slate-500 text-sm mb-6">Hozircha bu bo'limda savollar yo'q.</p>
                            <a href="blok_savol_qoshish.php" class="text-blue-600 font-semibold hover:underline text-sm">
                                Birinchi savolni qo'shish &rarr;
                            </a>
                        </div>
                    <?php endif; ?>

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