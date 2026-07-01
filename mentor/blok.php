<?php
/**
 * Blok Test - Dashboard
 * Xavfsizlik: Yuqori
 * Faqat 'Rayow_40770' uchun ruxsat beriladi.
 */

// 1. Sessiyani boshlash va bazaga ulanish
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../admin/config.php';

// 2. Vaqt zonasi
date_default_timezone_set('Asia/Tashkent');

// 3. XAVFSIZLIK TEKSHIRUVI (Kengaytirilgan)
// a) Sessiya mavjudmi?
// b) Login 'Rayow_40770' ga tengmi? (Eng muhim shart!)
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['user_login'] !== 'Rayow_40770') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// 4. Chiqish (Logout) logikasi
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

 $admin_name = $_SESSION['admin_name'] ?? 'Admin';

// 5. Statistika ma'lumotlarini olish (Xatoliklarni oldini olish bilan)
try {
    $stats = [
        'fanlar' => $pdo->query("SELECT COUNT(*) FROM fanlar WHERE status = 1")->fetchColumn() ?: 0,
        'savollar' => $pdo->query("SELECT COUNT(*) FROM savollar WHERE status = 1")->fetchColumn() ?: 0,
        'testlar' => $pdo->query("SELECT COUNT(*) FROM testlar WHERE holat = 'tugagan'")->fetchColumn() ?: 0,
        'bugun' => $pdo->query("SELECT COUNT(*) FROM testlar WHERE DATE(boshlangan_vaqt) = CURDATE()")->fetchColumn() ?: 0,
        'ortacha' => $pdo->query("SELECT AVG(umumiy_ball) FROM testlar WHERE holat = 'tugagan'")->fetchColumn() ?: 0,
        'eng_yuqori' => $pdo->query("SELECT MAX(umumiy_ball) FROM testlar WHERE holat = 'tugagan'")->fetchColumn() ?: 0,
    ];

    // Fanlar bo'yicha savollar
    $fan_stats = $pdo->query("
        SELECT f.nomi, f.turi, COUNT(s.id) as soni
        FROM fanlar f
        LEFT JOIN savollar s ON f.id = s.fan_id AND s.status = 1
        WHERE f.status = 1
        GROUP BY f.id
        ORDER BY f.turi DESC, f.nomi
    ")->fetchAll(PDO::FETCH_ASSOC);

    // So'nggi testlar
    $recent = $pdo->query("
        SELECT t.id, t.umumiy_ball, t.togridan_togri_savollar, t.tugagan_vaqt,
               f1.nomi as fan1, f2.nomi as fan2
        FROM testlar t
        JOIN fanlar f1 ON t.birinchi_fan_id = f1.id
        JOIN fanlar f2 ON t.ikkinchi_fan_id = f2.id
        WHERE t.holat = 'tugagan'
        ORDER BY t.tugagan_vaqt DESC
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Agar jadvallar mavjud bo'lmasa yoki xatolik bo'lsa
    $stats = ['fanlar' => 0, 'savollar' => 0, 'testlar' => 0, 'bugun' => 0, 'ortacha' => 0, 'eng_yuqori' => 0];
    $fan_stats = [];
    $recent = [];
    // ishlab chiqarishda xatolikni logga yozish kerak, ekranga chiqarmaslik kerak
}
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blok Test | EduPro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        
        .glass-panel {
            background: rgba(21, 23, 37, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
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
        .delay-100 { animation-delay: 0.1s; }
        .delay-200 { animation-delay: 0.2s; }
        .delay-300 { animation-delay: 0.3s; }
        .progress-bar {
            background: linear-gradient(90deg, #6366f1 0%, #8b5cf6 100%);
        }
    </style>
</head>

<body class="antialiased overflow-hidden">

    <div class="flex h-screen">
        
        <!-- SIDEBAR -->
        <aside class="w-20 lg:w-64 flex flex-col justify-between glass-sidebar fixed inset-y-0 left-0 z-50">
            <div>
                <div class="h-20 flex items-center justify-center lg:justify-start lg:px-8 border-b border-white/5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center shadow-lg shadow-brand-500/30">
                        <i class="fas fa-layer-group text-white text-lg"></i>
                    </div>
                    <span class="ml-3 font-bold text-xl tracking-wide hidden lg:block text-white">Edu<span class="text-brand-500">Pro</span></span>
                </div>

                <nav class="mt-8 px-2 lg:px-4 space-y-2">
                    <a href="dashboard.php" class="flex items-center gap-4 px-4 py-3 rounded-xl bg-brand-500/10 text-brand-500 border border-brand-500/20 transition-all">
                        <i class="fas fa-home w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Dashboard</span>
                        <div class="ml-auto w-1.5 h-1.5 rounded-full bg-brand-500 shadow-[0_0_10px_#6366f1] hidden lg:block"></div>
                    </a>
                    <a href="users.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent transition-all">
                        <i class="fas fa-users w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Foydalanuvchilar</span>
                    </a>
                    <a href="tests.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent transition-all">
                        <i class="fas fa-flask w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Testlar</span>
                    </a>
                    
                    <!-- Blok Test Submenu -->
                    <div class="pt-2">
                        <a href="blok.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent transition-all">
                            <i class="fas fa-layer-group w-5 text-center text-lg"></i>
                            <span class="font-medium hidden lg:block">Blok Test</span>
                        </a>
                        <div class="ml-8 mt-1 space-y-1 hidden lg:block">
                            <a href="blok_fanlar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 text-sm">
                                <i class="fas fa-book w-4"></i> Fanlar
                            </a>
                            <a href="blok_savollar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 text-sm">
                                <i class="fas fa-question-circle w-4"></i> Savollar
                            </a>
                            <a href="blok_natijalar.php" class="flex items-center gap-3 px-4 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 text-sm">
                                <i class="fas fa-trophy w-4"></i> Natijalar
                            </a>
                        </div>
                    </div>
                    
                    <a href="natijalar.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent transition-all">
                        <i class="fas fa-chart-pie w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Natijalar</span>
                    </a>
                </nav>
            </div>

            <div class="p-4 border-t border-white/5">
                <a href="?action=logout" class="flex items-center justify-center lg:justify-start gap-4 px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/10 transition-all">
                    <i class="fas fa-sign-out-alt w-5 text-center"></i>
                    <span class="font-medium hidden lg:block">Chiqish</span>
                </a>
            </div>
        </aside>

        <!-- MAIN -->
        <div class="flex-1 lg:ml-64 relative">
            <div class="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] bg-brand-500/10 rounded-full blur-[100px] pointer-events-none"></div>
            <div class="absolute bottom-[-10%] left-[-5%] w-[400px] h-[400px] bg-purple-600/10 rounded-full blur-[100px] pointer-events-none"></div>

            <!-- HEADER -->
            <header class="h-20 flex items-center justify-between px-8 z-40 sticky top-0">
                <div>
                    <h2 class="text-2xl font-bold text-white fade-in-up">Blok Test</h2>
                    <p class="text-sm text-slate-400 fade-in-up delay-100">DTM standartlaridagi test tizimi</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-white"><?= htmlspecialchars($admin_name) ?></p>
                        <p class="text-xs text-brand-500">Administrator</p>
                    </div>
                    <div class="w-10 h-10 rounded-full border border-white/20">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($admin_name) ?>&background=6366f1&color=fff" class="w-full h-full rounded-full" alt="Admin">
                    </div>
                </div>
            </header>

            <!-- CONTENT -->
            <main class="p-8 overflow-y-auto h-[calc(100vh-80px)]">
                
                <!-- STATS -->
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
                    <div class="glass-panel p-5 rounded-2xl glow-box fade-in-up delay-100">
                        <div class="w-10 h-10 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center mb-3">
                            <i class="fas fa-book"></i>
                        </div>
                        <p class="text-2xl font-bold text-white"><?= $stats['fanlar'] ?></p>
                        <p class="text-xs text-slate-400">Fanlar</p>
                    </div>
                    
                    <div class="glass-panel p-5 rounded-2xl glow-box fade-in-up delay-100">
                        <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center mb-3">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <p class="text-2xl font-bold text-white"><?= $stats['savollar'] ?></p>
                        <p class="text-xs text-slate-400">Savollar</p>
                    </div>
                    
                    <div class="glass-panel p-5 rounded-2xl glow-box fade-in-up delay-200">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center mb-3">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <p class="text-2xl font-bold text-white"><?= $stats['testlar'] ?></p>
                        <p class="text-xs text-slate-400">Testlar</p>
                    </div>
                    
                    <div class="glass-panel p-5 rounded-2xl glow-box fade-in-up delay-200">
                        <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center mb-3">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <p class="text-2xl font-bold text-white"><?= $stats['bugun'] ?></p>
                        <p class="text-xs text-slate-400">Bugun</p>
                    </div>
                    
                    <div class="glass-panel p-5 rounded-2xl glow-box fade-in-up delay-300">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center mb-3">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <p class="text-2xl font-bold text-white"><?= number_format($stats['ortacha'], 1) ?></p>
                        <p class="text-xs text-slate-400">O'rtacha ball</p>
                    </div>
                    
                    <div class="glass-panel p-5 rounded-2xl glow-box fade-in-up delay-300">
                        <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center mb-3">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <p class="text-2xl font-bold text-white"><?= number_format($stats['eng_yuqori'], 1) ?></p>
                        <p class="text-xs text-slate-400">Eng yuqori</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    
                    <!-- Fanlar bo'yicha savollar -->
                    <div class="glass-panel rounded-2xl overflow-hidden fade-in-up delay-200">
                        <div class="p-5 border-b border-white/5 flex justify-between items-center">
                            <h3 class="font-bold text-white flex items-center gap-2">
                                <i class="fas fa-chart-bar text-brand-400"></i>
                                Fanlar bo'yicha savollar
                            </h3>
                            <a href="blok_fanlar.php" class="text-xs text-brand-400 hover:text-brand-300">Batafsil</a>
                        </div>
                        <div class="p-5 space-y-4 max-h-80 overflow-y-auto">
                            <?php if (!empty($fan_stats)): ?>
                                <?php foreach ($fan_stats as $fs): 
                                    $max = $fs['turi'] === 'asosiy' ? 30 : 10;
                                    $percent = min(100, ($fs['soni'] / $max) * 100);
                                ?>
                                <div>
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-white font-medium"><?= htmlspecialchars($fs['nomi']) ?></span>
                                        <span class="text-slate-400"><?= $fs['soni'] ?>/<?= $max ?></span>
                                    </div>
                                    <div class="h-2 bg-dark-700 rounded-full overflow-hidden">
                                        <div class="progress-bar h-full rounded-full transition-all duration-500" style="width: <?= $percent ?>%"></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-center text-slate-500 py-8">Fanlar topilmadi</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- So'nggi natijalar -->
                    <div class="glass-panel rounded-2xl overflow-hidden fade-in-up delay-300">
                        <div class="p-5 border-b border-white/5 flex justify-between items-center">
                            <h3 class="font-bold text-white flex items-center gap-2">
                                <i class="fas fa-trophy text-brand-400"></i>
                                So'nggi natijalar
                            </h3>
                            <a href="blok_natijalar.php" class="text-xs text-brand-400 hover:text-brand-300">Batafsil</a>
                        </div>
                        <div class="divide-y divide-white/5 max-h-80 overflow-y-auto">
                            <?php if (!empty($recent)): ?>
                                <?php foreach ($recent as $r): 
                                    $foiz = round(($r['umumiy_ball'] / 189) * 100, 1);
                                ?>
                                <div class="p-4 flex items-center justify-between hover:bg-white/5 transition-colors">
                                    <div>
                                        <p class="text-sm font-medium text-white"><?= htmlspecialchars($r['fan1']) ?> + <?= htmlspecialchars($r['fan2']) ?></p>
                                        <p class="text-xs text-slate-400"><?= date('d.m.Y H:i', strtotime($r['tugagan_vaqt'])) ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-lg font-bold text-white"><?= number_format($r['umumiy_ball'], 1) ?></p>
                                        <span class="text-xs px-2 py-0.5 rounded-lg <?= $foiz >= 70 ? 'bg-emerald-500/20 text-emerald-400' : ($foiz >= 50 ? 'bg-amber-500/20 text-amber-400' : 'bg-red-500/20 text-red-400') ?>">
                                            <?= $foiz ?>%
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-center text-slate-500 py-8">Natijalar topilmadi</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tezkor amallar -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 fade-in-up delay-300">
                    <a href="blok_fanlar.php" class="glass-panel p-6 rounded-2xl glow-box flex items-center gap-4 group">
                        <div class="w-12 h-12 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center group-hover:bg-blue-500 group-hover:text-white transition-all">
                            <i class="fas fa-book text-xl"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-white">Fanlar boshqaruvi</h4>
                            <p class="text-xs text-slate-400">Fan qo'shish va tahrirlash</p>
                        </div>
                        <i class="fas fa-arrow-right ml-auto text-slate-500 group-hover:text-brand-400 transition-colors"></i>
                    </a>
                    
                    <a href="blok_savollar.php" class="glass-panel p-6 rounded-2xl glow-box flex items-center gap-4 group">
                        <div class="w-12 h-12 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center group-hover:bg-purple-500 group-hover:text-white transition-all">
                            <i class="fas fa-question-circle text-xl"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-white">Savollar boshqaruvi</h4>
                            <p class="text-xs text-slate-400">Savol qo'shish va tahrirlash</p>
                        </div>
                        <i class="fas fa-arrow-right ml-auto text-slate-500 group-hover:text-brand-400 transition-colors"></i>
                    </a>
                    
                    <a href="blok_natijalar.php" class="glass-panel p-6 rounded-2xl glow-box flex items-center gap-4 group">
                        <div class="w-12 h-12 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center group-hover:bg-amber-500 group-hover:text-white transition-all">
                            <i class="fas fa-trophy text-xl"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-white">Natijalar</h4>
                            <p class="text-xs text-slate-400">Test natijalarini ko'rish</p>
                        </div>
                        <i class="fas fa-arrow-right ml-auto text-slate-500 group-hover:text-brand-400 transition-colors"></i>
                    </a>
                </div>

                <footer class="mt-12 mb-4 text-center text-xs text-slate-600">
                    &copy; <?= date('Y') ?> EduPro Admin Panel. All rights reserved.
                </footer>
            </main>
        </div>
    </div>

</body>
</html>