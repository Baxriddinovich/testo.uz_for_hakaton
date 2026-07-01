<?php
/**
 * Blok Test - Boshqaruv Paneli
 * Versiya: 2.0 (Tozalangan va Yangilangan)
 * Xavfsizlik: Yuqori
 */

// 1. Sessiya va Bazaga ulanish
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../admin/config.php';

// 2. Vaqt zonasi
date_default_timezone_set('Asia/Tashkent');

// 3. XAVFSIZLIK TEKSHIRUVI
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['user_login'] !== 'Rayow_40770') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// 4. Chiqish (Logout) - JS orqali tasdiqlash qo'shiladi, lekin backend ham saqlanib qoladi
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

 $admin_name = $_SESSION['admin_name'] ?? 'Admin';

// 5. Statistika
try {
    // Umumiy hisob-kitoblar
    $stats = [
        'fanlar' => $pdo->query("SELECT COUNT(*) FROM fanlar WHERE status = 1")->fetchColumn() ?: 0,
        'savollar' => $pdo->query("SELECT COUNT(*) FROM savollar WHERE status = 1")->fetchColumn() ?: 0,
        'testlar' => $pdo->query("SELECT COUNT(*) FROM testlar WHERE holat = 'tugagan'")->fetchColumn() ?: 0,
        'bugun' => $pdo->query("SELECT COUNT(*) FROM testlar WHERE DATE(boshlangan_vaqt) = CURDATE()")->fetchColumn() ?: 0,
        'ortacha' => $pdo->query("SELECT AVG(umumiy_ball) FROM testlar WHERE holat = 'tugagan'")->fetchColumn() ?: 0,
        'eng_yuqori' => $pdo->query("SELECT MAX(umumiy_ball) FROM testlar WHERE holat = 'tugagan'")->fetchColumn() ?: 0,
    ];

    // Fanlar bo'yicha hisobot
    $fan_stats = $pdo->query("
        SELECT f.nomi, f.turi, COUNT(s.id) as soni
        FROM fanlar f
        LEFT JOIN savollar s ON f.id = s.fan_id AND s.status = 1
        WHERE f.status = 1
        GROUP BY f.id
        ORDER BY f.turi DESC, f.nomi
    ")->fetchAll(PDO::FETCH_ASSOC);

    // So'nggi natijalar
    $recent = $pdo->query("
        SELECT t.id, t.umumiy_ball, t.tugagan_vaqt,
               f1.nomi as fan1, f2.nomi as fan2
        FROM testlar t
        JOIN fanlar f1 ON t.birinchi_fan_id = f1.id
        JOIN fanlar f2 ON t.ikkinchi_fan_id = f2.id
        WHERE t.holat = 'tugagan'
        ORDER BY t.tugagan_vaqt DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $stats = ['fanlar' => 0, 'savollar' => 0, 'testlar' => 0, 'bugun' => 0, 'ortacha' => 0, 'eng_yuqori' => 0];
    $fan_stats = [];
    $recent = [];
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blok Test Admin | Dashboard</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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
                        slate: { 850: '#151e2e' }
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
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        /* Sidebar Transition */
        .sidebar-transition { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        
        /* Glass Effect */
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
        
        /* Animation */
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.5s ease-out forwards; }
        
        /* Loading Skeleton */
        .skeleton { background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; }
        @keyframes loading { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 font-sans antialiased overflow-hidden">

    <div class="flex h-screen w-full relative">

        <!-- MOBILE OVERLAY -->
        <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-20 hidden lg:hidden backdrop-blur-sm transition-opacity opacity-0"></div>

        <!-- SIDEBAR -->
        <aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-30 w-72 bg-dark-900 text-white transform -translate-x-full lg:translate-x-0 sidebar-transition shadow-2xl lg:shadow-none flex flex-col h-full border-r border-slate-700/50">
            
            <!-- Sidebar Header -->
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

            <!-- Navigation -->
            <nav class="flex-1 px-4 py-6 overflow-y-auto space-y-8">
                
                <!-- Main Group -->
                <div>
                    <p class="px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Boshqaruv</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="blok_dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-blue-600 text-white shadow-lg shadow-blue-900/20 group transition-all">
                                <i class="fas fa-chart-pie w-5 text-center"></i>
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
                            <a href="blok_savollar.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-all group">
                                <i class="fas fa-question-circle w-5 text-center group-hover:text-purple-400 transition-colors"></i>
                                <span class="font-medium text-sm">Savollar Bazasi</span>
                            </a>
                        </li>
                        <li>
                           
                        </li>
                    </ul>
                </div>

            </nav>

            <!-- Sidebar Footer -->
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
                    <button onclick="confirmLogout()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-red-500/10 hover:text-red-500 transition-all" title="Chiqish">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </div>
            </div>
        </aside>

        <!-- MAIN CONTENT WRAPPER -->
        <div class="flex-1 flex flex-col h-full overflow-hidden w-full">
            
            <!-- HEADER -->
            <header class="glass h-20 border-b border-slate-200 sticky top-0 z-10 px-6 lg:px-10 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <button onclick="toggleSidebar()" class="lg:hidden w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-50 shadow-sm">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">Boshqaruv Paneli</h2>
                        <p class="text-xs text-slate-500 font-medium">Tizimning umumiy holati va statistikasi</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Date -->
                    <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-slate-200 shadow-sm">
                        <i class="far fa-calendar-alt text-blue-500"></i>
                        <span class="text-sm font-semibold text-slate-600"><?= date('d M, Y') ?></span>
                    </div>

                    <!-- Notifications -->
                    <button class="relative w-10 h-10 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-600 hover:text-blue-600 hover:border-blue-200 transition-all shadow-sm">
                        <i class="far fa-bell"></i>
                        <span class="absolute top-2 right-2.5 w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
                    </button>
                </div>
            </header>

            <!-- SCROLLABLE CONTENT -->
            <main class="flex-1 overflow-y-auto p-6 lg:p-10 scroll-smooth">
                
                <div class="max-w-7xl mx-auto space-y-8">

                    <!-- STATS GRID -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 animate-fade-in">
                        
                        <!-- Card 1 -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-soft hover:shadow-md hover:-translate-y-1 transition-all duration-300 group">
                            <div class="flex justify-between items-start mb-4">
                                <div class="p-3 rounded-xl bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <i class="fas fa-book text-xl"></i>
                                </div>
                                <span class="text-xs font-bold text-emerald-500 bg-emerald-50 px-2 py-1 rounded-full">+12%</span>
                            </div>
                            <h3 class="text-3xl font-bold text-slate-800 mb-1"><?= $stats['fanlar'] ?></h3>
                            <p class="text-sm font-medium text-slate-400">Jami Fanlar</p>
                        </div>

                        <!-- Card 2 -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-soft hover:shadow-md hover:-translate-y-1 transition-all duration-300 group">
                            <div class="flex justify-between items-start mb-4">
                                <div class="p-3 rounded-xl bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                                    <i class="fas fa-question text-xl"></i>
                                </div>
                                <span class="text-xs font-bold text-emerald-500 bg-emerald-50 px-2 py-1 rounded-full">+5%</span>
                            </div>
                            <h3 class="text-3xl font-bold text-slate-800 mb-1"><?= $stats['savollar'] ?></h3>
                            <p class="text-sm font-medium text-slate-400">Savollar Bazasi</p>
                        </div>

                        <!-- Card 3 -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-soft hover:shadow-md hover:-translate-y-1 transition-all duration-300 group">
                            <div class="flex justify-between items-start mb-4">
                                <div class="p-3 rounded-xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                    <i class="fas fa-check-double text-xl"></i>
                                </div>
                                <span class="text-xs font-bold text-slate-400 bg-slate-100 px-2 py-1 rounded-full">Bugun: <?= $stats['bugun'] ?></span>
                            </div>
                            <h3 class="text-3xl font-bold text-slate-800 mb-1"><?= $stats['testlar'] ?></h3>
                            <p class="text-sm font-medium text-slate-400">Yakunlangan Testlar</p>
                        </div>

                        <!-- Card 4 -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-soft hover:shadow-md hover:-translate-y-1 transition-all duration-300 group">
                            <div class="flex justify-between items-start mb-4">
                                <div class="p-3 rounded-xl bg-amber-50 text-amber-600 group-hover:bg-amber-600 group-hover:text-white transition-colors">
                                    <i class="fas fa-star text-xl"></i>
                                </div>
                            </div>
                            <h3 class="text-3xl font-bold text-slate-800 mb-1"><?= number_format($stats['ortacha'], 1) ?></h3>
                            <p class="text-sm font-medium text-slate-400">O'rtacha Ball</p>
                        </div>
                    </div>

                    <!-- CONTENT ROW -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        
                        <!-- LEFT: Quick Actions -->
                        <div class="lg:col-span-1 space-y-6">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-bold text-slate-800">Tezkor Amallar</h3>
                            </div>
                            
                            <div class="grid grid-cols-1 gap-4">
                                <a href="blok_fanlar.php" class="group relative overflow-hidden bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-lg transition-all duration-300">
                                    <div class="relative z-10 flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-lg group-hover:scale-110 transition-transform">
                                            <i class="fas fa-plus"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-slate-800 group-hover:text-blue-600 transition-colors">Fan Qo'shish</h4>
                                            <p class="text-xs text-slate-500 mt-1">Yangi yo'nalish yaratish</p>
                                        </div>
                                    </div>
                                    <div class="absolute right-0 top-0 w-24 h-full bg-gradient-to-l from-blue-50 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                </a>

                                <a href="blok_savollar.php" class="group relative overflow-hidden bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-lg transition-all duration-300">
                                    <div class="relative z-10 flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center text-lg group-hover:scale-110 transition-transform">
                                            <i class="fas fa-database"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-slate-800 group-hover:text-purple-600 transition-colors">Savol Kiritish</h4>
                                            <p class="text-xs text-slate-500 mt-1">Bazani to'ldirish</p>
                                        </div>
                                    </div>
                                    <div class="absolute right-0 top-0 w-24 h-full bg-gradient-to-l from-purple-50 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                </a>

                                <a href="blok_natijalar.php" class="group relative overflow-hidden bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-lg transition-all duration-300">
                                    <div class="relative z-10 flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg group-hover:scale-110 transition-transform">
                                            <i class="fas fa-file-excel"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-slate-800 group-hover:text-emerald-600 transition-colors">Hisobotlar</h4>
                                            <p class="text-xs text-slate-500 mt-1">Excel yuklab olish</p>
                                        </div>
                                    </div>
                                    <div class="absolute right-0 top-0 w-24 h-full bg-gradient-to-l from-emerald-50 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                </a>
                            </div>
                        </div>

                        <!-- RIGHT: Fanlar bo'yicha savollar (Limit yo'q, toza ro'yxat) -->
                        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 shadow-sm flex flex-col h-full">
                            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50 rounded-t-2xl">
                                <div>
                                    <h3 class="font-bold text-slate-800 text-lg">Fanlar bo'yicha Savollar</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Bazadagi jami savollar soni (hech qanday limit yo'q)</p>
                                </div>
                                <div class="text-right">
                                    <span class="block text-2xl font-bold text-slate-800"><?= $stats['savollar'] ?></span>
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Jami Savol</span>
                                </div>
                            </div>
                            
                            <div class="p-0 flex-1 overflow-y-auto max-h-[340px]">
                                <?php if (!empty($fan_stats)): ?>
                                    <table class="w-full text-sm text-left">
                                        <thead class="bg-slate-50 text-slate-500 font-semibold text-xs uppercase sticky top-0 shadow-sm">
                                            <tr>
                                                <th class="px-6 py-3">Fan Nomi</th>
                                                <th class="px-6 py-3 text-center">Turi</th>
                                                <th class="px-6 py-3 text-right">Soni</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <?php foreach ($fan_stats as $fs): ?>
                                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                                <td class="px-6 py-3.5 font-medium text-slate-700 group-hover:text-blue-700 transition-colors">
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-8 h-8 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-400 group-hover:border-blue-200 group-hover:text-blue-500 transition-colors">
                                                            <i class="fas fa-book text-xs"></i>
                                                        </div>
                                                        <?= htmlspecialchars($fs['nomi']) ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-3.5 text-center">
                                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide border
                                                        <?= $fs['turi'] === 'asosiy' ? 'bg-blue-50 text-blue-600 border-blue-100' : 'bg-purple-50 text-purple-600 border-purple-100' ?>">
                                                        <?= $fs['turi'] === 'asosiy' ? 'Asosiy' : 'Qo\'shimcha' ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-3.5 text-right">
                                                    <span class="inline-flex items-center justify-center px-3 py-1 bg-slate-100 text-slate-700 rounded-md font-bold text-sm min-w-[3rem] group-hover:bg-blue-600 group-hover:text-white transition-all">
                                                        <?= $fs['soni'] ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <div class="flex flex-col items-center justify-center h-40 text-slate-400">
                                        <i class="fas fa-box-open text-3xl mb-2 opacity-50"></i>
                                        <span class="text-sm">Ma'lumot topilmadi</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- RECENT RESULTS TABLE -->
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden animate-fade-in" style="animation-delay: 0.1s;">
                        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-slate-800 text-lg">So'nggi Natijalar</h3>
                                <p class="text-xs text-slate-500">Foydalanuvchilarning yakunlangan testlari</p>
                            </div>
                            <div class="flex gap-2">
                                <button onclick="showNotification('Ma\'lumotlar yangilandi...', 'success')" class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
                                    <i class="fas fa-sync-alt mr-1"></i> Yangilash
                                </button>
                                <a href="blok_natijalar.php" class="px-3 py-1.5 text-xs font-medium text-white bg-slate-800 rounded-lg hover:bg-slate-700 transition-colors shadow-lg shadow-slate-200">
                                    Barchasini ko'rish
                                </a>
                            </div>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-slate-50 text-slate-500 font-semibold text-xs uppercase border-b border-slate-100">
                                    <tr>
                                        <th class="px-6 py-4">ID</th>
                                        <th class="px-6 py-4">Fanlar</th>
                                        <th class="px-6 py-4">Sana</th>
                                        <th class="px-6 py-4 text-right">Ball</th>
                                        <th class="px-6 py-4 text-center">Foiz</th>
                                        <th class="px-6 py-4 text-center">Holat</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <?php if (!empty($recent)): ?>
                                        <?php foreach ($recent as $r): 
                                            $foiz = round(($r['umumiy_ball'] / 189) * 100, 1);
                                            
                                            // Dynamic Badge Colors
                                            if ($foiz >= 70) {
                                                $badgeClass = 'bg-emerald-100 text-emerald-700 border-emerald-200';
                                                $statusText = 'A\'lo';
                                            } elseif ($foiz >= 50) {
                                                $badgeClass = 'bg-amber-100 text-amber-700 border-amber-200';
                                                $statusText = 'Yaxshi';
                                            } else {
                                                $badgeClass = 'bg-red-100 text-red-700 border-red-200';
                                                $statusText = 'Qoniqarsiz';
                                            }
                                        ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors group">
                                            <td class="px-6 py-4 font-mono text-xs text-slate-400">#<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                            <td class="px-6 py-4">
                                                <div class="flex flex-col">
                                                    <span class="font-bold text-slate-700 text-sm"><?= htmlspecialchars($r['fan1']) ?></span>
                                                    <span class="text-xs text-slate-400 flex items-center gap-1">
                                                        <i class="fas fa-plus text-[8px]"></i> <?= htmlspecialchars($r['fan2']) ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-slate-500 text-xs">
                                                <i class="far fa-clock mr-1"></i> <?= date('d.m.y H:i', strtotime($r['tugagan_vaqt'])) ?>
                                            </td>
                                            <td class="px-6 py-4 text-right font-bold text-slate-800">
                                                <?= number_format($r['umumiy_ball'], 1) ?> <span class="text-xs text-slate-400 font-normal">/ 189</span>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <div class="flex flex-col items-center">
                                                    <span class="font-bold text-slate-700"><?= $foiz ?>%</span>
                                                    <div class="w-16 h-1.5 bg-slate-100 rounded-full mt-1 overflow-hidden">
                                                        <div class="h-full rounded-full <?= $foiz >= 70 ? 'bg-emerald-500' : ($foiz >= 50 ? 'bg-amber-500' : 'bg-red-500') ?>" style="width: <?= $foiz ?>%"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase border <?= $badgeClass ?>">
                                                    <?= $statusText ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-12 text-slate-400 text-sm">
                                                <i class="fas fa-clipboard-list text-3xl mb-3 opacity-30"></i>
                                                <p>Hali test natijalari yo'q</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Footer -->
                    <footer class="text-center pt-8 pb-4 border-t border-slate-200">
                        <p class="text-xs text-slate-400">
                            &copy; <?= date('Y') ?> Blok Test Administrator Panel. All rights reserved. 
                            <span class="text-slate-300 mx-2">|</span> 
                            Versiya 2.0 (Secure)
                        </p>
                    </footer>

                </div>
            </main>
        </div>
    </div>

    <!-- TOAST NOTIFICATION CONTAINER -->
    <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2"></div>

    <!-- JAVASCRIPT LOGIC -->
    <script>
        // 1. Sidebar Toggle Function (Responsive)
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            
            // Mobile toggle logic
            if (sidebar.classList.contains('-translate-x-full')) {
                // Open
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                setTimeout(() => overlay.classList.remove('opacity-0'), 10);
            } else {
                // Close
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('opacity-0');
                setTimeout(() => overlay.classList.add('hidden'), 300);
            }
        }

        // 2. Confirm Logout Function (Xatolik oldini olish uchun)
        function confirmLogout() {
            // Bootstrap style modal logic could go here, but for simplicity using confirm
            if(confirm("Tizimdan chiqishni tasdiqlaysizmi?")) {
                window.location.href = "?action=logout";
            }
        }

        // 3. Toast Notification System (Toll Function)
        function showNotification(message, type = 'info') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            
            // Colors based on type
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

            toast.className = `${bgClass} text-white px-6 py-3 rounded-xl shadow-lg shadow-slate-300/50 flex items-center gap-3 transform translate-y-10 opacity-0 transition-all duration-300`;
            toast.innerHTML = `
                <i class="fas ${icon}"></i>
                <span class="font-medium text-sm">${message}</span>
            `;

            container.appendChild(toast);

            // Animate in
            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-10', 'opacity-0');
            });

            // Remove after 3 seconds
            setTimeout(() => {
                toast.classList.add('translate-y-10', 'opacity-0');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 3000);
        }

        // 4. Initialize: Check window size for sidebar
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
    </script>
</body>
</html>