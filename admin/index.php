<?php
session_start();
require 'config.php';
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: dashboard.php");
    exit;
}

 $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
    $stmt->execute([$login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Parol tekshirish (Hash yoki oddiy matn)
        $pass_check = password_verify($password, $user['password']) || $password === $user['password'];

        if ($pass_check) {
            if ($user['role'] === 'admin') {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['admin_role'] = $user['role'];

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Sizga bu bo‘limga kirish taqiqlangan! (Ruxsat: Admin)";
            }
        } else {
            $error = "Parol noto‘g‘ri!";
        }
    } else {
        $error = "Login topilmadi!";
    }
}
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tizimga Kirish</title>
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
                        brand: { 500: '#6366f1', 600: '#4f46e6' }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #0B0C15;
            color: #e2e8f0;
            overflow: hidden; /* Scrollni olib tashlash */
        }
        
        .glass-panel {
            background: rgba(21, 23, 37, 0.6);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .input-field {
            background: rgba(11, 12, 21, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            transition: all 0.3s ease;
        }
        
        .input-field:focus {
            background: rgba(11, 12, 21, 0.9);
            border-color: #6366f1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            outline: none;
        }

        .fade-in-up {
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(30px);
        }
        
        @keyframes fadeInUp {
            to { opacity: 1; transform: translateY(0); }
        }

        .floating-shapes div {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            z-index: -1;
            animation: float 10s infinite ease-in-out alternate;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0); }
            100% { transform: translate(20px, 40px); }
        }
    </style>
</head>

<body class="h-screen w-full flex items-center justify-center relative antialiased">
    
    <!-- Background Ambient Glows -->
    <div class="absolute top-[-10%] left-[-10%] w-96 h-96 bg-brand-500/20 rounded-full blur-[100px] pointer-events-none floating-shapes"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-96 h-96 bg-purple-600/20 rounded-full blur-[100px] pointer-events-none floating-shapes" style="animation-delay: -5s;"></div>

    <!-- Login Container -->
    <div class="relative z-10 w-full max-w-md p-8 mx-4">
        
        <div class="glass-panel rounded-3xl p-8 md:p-10 fade-in-up">
            
            <!-- Logo Section -->
            <div class="text-center mb-10">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-brand-500 to-purple-600 flex items-center justify-center shadow-lg shadow-brand-500/40 mb-4">
                    <i class="fas fa-layer-group text-white text-2xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-white tracking-tight mb-2">aDMiN</h1>
                <p class="text-slate-400 text-sm font-medium">Boshqaruv paneliga xush kelibsiz</p>
            </div>

            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="mb-6 p-4 rounded-xl flex items-center gap-3 bg-red-500/10 border border-red-500/20 text-red-400 text-sm animate-pulse">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase mb-2 tracking-wider">Login</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-user text-slate-500"></i>
                        </div>
                        <input type="text" name="login" 
                               class="input-field w-full rounded-xl py-3.5 pl-11 pr-4 text-sm placeholder-slate-600" 
                               placeholder="admin" required autofocus>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase mb-2 tracking-wider">Parol</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-slate-500"></i>
                        </div>
                        <input type="password" name="password" 
                               class="input-field w-full rounded-xl py-3.5 pl-11 pr-4 text-sm placeholder-slate-600" 
                               placeholder="••••••••" required>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center cursor-pointer text-slate-400 hover:text-white transition-colors">
                        <input type="checkbox" class="w-4 h-4 rounded border-slate-600 bg-dark-800 text-brand-500 focus:ring-brand-500 focus:ring-offset-0 mr-2">
                        Eslab qolish
                    </label>
                    <a href="#" class="text-brand-500 hover:text-brand-400 font-medium transition-colors">
                        Parolni unutdingizmi?
                    </a>
                </div>

                <button type="submit" 
                        class="w-full py-3.5 rounded-xl bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white font-bold shadow-lg shadow-brand-500/25 hover:shadow-brand-500/40 transform hover:-translate-y-0.5 transition-all duration-200">
                    Tizimga kirish
                </button>
            </form>

            <div class="mt-8 text-center border-t border-white/5 pt-6">
                <p class="text-xs text-slate-500">
                    &copy; <?= date('Y') ?> Baxriddinovich. All rights reserved.
                </p>
            </div>
        </div>
    </div>

</body>
</html>