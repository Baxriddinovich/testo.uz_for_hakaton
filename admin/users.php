<?php
session_start();
require 'config.php';

// Admin tekshiruvi
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

// Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// --- FOYDALANUVCHI BO'YICHA MANTIQLAR ---

// O'chirish
if (isset($_GET['delete_user'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$_GET['delete_user']]);
    setFlash('success', 'Foydalanuvchi o\'chirildi.');
    header("Location: users.php");
    exit;
}

// Tahrirlash (Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) die("Xatolik.");
    
    $id = $_POST['id'];
    $name = $_POST['name'];
    $login = $_POST['login'];
    $gender = $_POST['gender'];
    $birth_date = $_POST['birth_date'];
    $role = $_POST['role'];
    $password = $_POST['password'];

    try {
        if (!empty($password)) {
            // $hashedPassword = password_hash($password, PASSWORD_DEFAULT); 
            $stmt = $pdo->prepare("UPDATE users SET name=?, login=?, gender=?, birth_date=?, role=?, password=? WHERE id=?");
            $stmt->execute([$name, $login, $gender, $birth_date, $role, $password, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, login=?, gender=?, birth_date=?, role=? WHERE id=?");
            $stmt->execute([$name, $login, $gender, $birth_date, $role, $id]);
        }
        setFlash('success', 'Ma\'lumotlar yangilandi.');
    } catch (PDOException $e) {
        setFlash('error', 'Xatolik yuz berdi.');
    }
    header("Location: users.php");
    exit;
}

// Qo'shish (Add)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) die("Xatolik.");
    
    try {
        $password = $_POST['password']; 
        $stmt = $pdo->prepare("INSERT INTO users (name, login, gender, birth_date, password, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['name'], $_POST['login'], $_POST['gender'], $_POST['birth_date'], $password, $_POST['role']]);
        setFlash('success', 'Foydalanuvchi qo\'shildi.');
    } catch (PDOException $e) {
        setFlash('error', 'Bunday login avval mavjud.');
    }
    header("Location: users.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="uz" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foydalanuvchilar boshqaruvi</title>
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
                    
                    <a href="users.php" class="flex items-center gap-4 px-4 py-3 rounded-xl bg-brand-500/10 text-brand-500 border border-brand-500/20 group transition-all duration-200">
                        <i class="fas fa-users w-5 text-center text-lg"></i>
                        <span class="font-medium hidden lg:block">Foydalanuvchilar</span>
                        <div class="ml-auto w-1.5 h-1.5 rounded-full bg-brand-500 shadow-[0_0_10px_#6366f1] hidden lg:block"></div>
                    </a>

                    <a href="tests.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 border border-transparent hover:border-white/5 group transition-all duration-200">
                        <i class="fas fa-flask w-5 text-center text-lg group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium hidden lg:block">Testlar</span>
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
                    <h2 class="text-2xl font-bold text-white fade-in-up">Foydalanuvchilar</h2>
                    <p class="text-sm text-slate-400 fade-in-up delay-100">Barcha tizim a'zolari va ularning rollari</p>
                </div>

                <div class="flex items-center gap-6 fade-in-up delay-100">
                    <!-- Search -->
                    <div class="hidden md:flex items-center bg-dark-800/50 border border-white/10 rounded-full px-4 py-2 focus-within:border-brand-500/50 transition-colors">
                        <i class="fas fa-search text-slate-500 text-sm"></i>
                        <input type="text" placeholder="Qidirish..." class="bg-transparent border-none outline-none text-sm text-white px-3 w-48 placeholder-slate-500">
                    </div>

                    <!-- Notification -->
                    <button class="relative p-2 text-slate-400 hover:text-white transition-colors">
                        <i class="fas fa-bell text-lg"></i>
                        <span class="absolute top-1 right-1 w-2 h-2 bg-brand-500 rounded-full animate-pulse"></span>
                    </button>

                    <!-- Profile -->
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

                <!-- ACTION BAR -->
                <div class="flex justify-end mb-6 fade-in-up delay-100">
                    <button onclick="openModal('addUserModal')" class="bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white px-6 py-2.5 rounded-xl shadow-lg shadow-brand-500/20 transition-all duration-300 flex items-center gap-2 hover:scale-105 active:scale-95">
                        <i class="fas fa-plus"></i> Yangi foydalanuvchi
                    </button>
                </div>

                <!-- TABLE CONTAINER -->
                <div class="glass-panel rounded-2xl overflow-hidden fade-in-up delay-200 glow-box">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-white/5 text-slate-400 uppercase text-xs font-bold tracking-wider">
                                <tr>
                                    <th class="px-6 py-4">Foydalanuvchi</th>
                                    <th class="px-6 py-4">Login</th>
                                    <th class="px-6 py-4">Rol</th>
                                    <th class="px-6 py-4">Jins</th>
                                    <th class="px-6 py-4 text-right">Amallar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/5">
                                <?php foreach ($pdo->query("SELECT * FROM users ORDER BY id DESC") as $u): ?>
                                    <tr class="hover:bg-white/5 transition duration-200 group">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-slate-700 to-slate-600 border border-white/10 flex items-center justify-center text-white text-xs font-bold shadow-lg">
                                                    <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-semibold text-white"><?= htmlspecialchars($u['name']) ?></p>
                                                    <p class="text-xs text-slate-500">ID: <?= $u['id'] ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="bg-dark-900 border border-white/10 text-slate-300 px-3 py-1 rounded-lg text-sm font-mono"><?= htmlspecialchars($u['login']) ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($u['role'] == 'admin'): ?>
                                                <span class="px-3 py-1 rounded-lg text-xs font-bold bg-red-500/10 text-red-400 border border-red-500/20 flex items-center w-fit gap-1">
                                                    <i class="fas fa-shield-alt text-[10px]"></i> Admin
                                                </span>
                                            <?php elseif ($u['role'] == 'teacher'): ?>
                                                <span class="px-3 py-1 rounded-lg text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center w-fit gap-1">
                                                    <i class="fas fa-chalkboard-teacher text-[10px]"></i> O'qituvchi
                                                </span>
                                            <?php else: ?>
                                                <span class="px-3 py-1 rounded-lg text-xs font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20 flex items-center w-fit gap-1">
                                                    <i class="fas fa-user text-[10px]"></i> Talaba
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-slate-400">
                                            <?= $u['gender'] ?>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                                <button onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)" class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-500 hover:bg-amber-500 hover:text-white border border-amber-500/20 transition-all duration-200 flex items-center justify-center">
                                                    <i class="fas fa-edit text-xs"></i>
                                                </button>
                                                <button onclick="deleteItem('users.php?delete_user=<?= $u['id'] ?>', 'Foydalanuvchi')" class="w-8 h-8 rounded-lg bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white border border-red-500/20 transition-all duration-200 flex items-center justify-center">
                                                    <i class="fas fa-trash text-xs"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- MODALS (Updated Dark Mode Style) -->
    <div id="modalOverlay" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4 transition-opacity duration-300 opacity-0">

        <!-- Add User Modal -->
        <div id="addUserModal" class="bg-dark-800 border border-white/10 rounded-2xl shadow-2xl w-full max-w-lg hidden transform transition-all scale-95 opacity-0">
            <form method="POST" class="flex flex-col max-h-[90vh]">
                <div class="p-6 border-b border-white/5 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <i class="fas fa-user-plus text-brand-500"></i> Yangi Foydalanuvchi
                    </h3>
                    <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                </div>
                <div class="p-6 overflow-y-auto space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="add_user" value="1">

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">F.I.SH</label>
                        <input type="text" name="name" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none transition-all placeholder-slate-600" required>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Login</label>
                            <input type="text" name="login" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-brand-500 outline-none transition-all placeholder-slate-600" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Parol</label>
                            <input type="password" name="password" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-brand-500 outline-none transition-all placeholder-slate-600" required>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Jins</label>
                            <select name="gender" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-brand-500 outline-none appearance-none cursor-pointer">
                                <option value="Erkak">Erkak</option>
                                <option value="Ayol">Ayol</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Tug'ilgan sana</label>
                            <input type="date" name="birth_date" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-brand-500 outline-none [color-scheme:dark]" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Rol</label>
                        <select name="role" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-brand-500 outline-none appearance-none cursor-pointer">
                            <option value="user">Talaba</option>
                            <option value="teacher">O'qituvchi</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="p-6 border-t border-white/5 flex justify-end gap-3 bg-dark-900/50 rounded-b-2xl">
                    <button type="button" onclick="closeModal()" class="px-5 py-2.5 text-slate-400 hover:text-white hover:bg-white/5 rounded-lg transition font-medium">Bekor qilish</button>
                    <button type="submit" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-500 text-white rounded-lg shadow-lg shadow-brand-500/25 transition-all font-medium">Saqlash</button>
                </div>
            </form>
        </div>

        <!-- Edit User Modal -->
        <div id="editUserModal" class="bg-dark-800 border border-white/10 rounded-2xl shadow-2xl w-full max-w-lg hidden transform transition-all scale-95 opacity-0">
            <form method="POST" class="flex flex-col max-h-[90vh]">
                <div class="p-6 border-b border-white/5 flex justify-between items-center bg-amber-500/5">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <i class="fas fa-user-edit text-amber-500"></i> Ma'lumotlarni o'zgartirish
                    </h3>
                    <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white transition-colors"><i class="fas fa-times"></i></button>
                </div>
                <div class="p-6 overflow-y-auto space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="edit_user" value="1">
                    <input type="hidden" name="id" id="edit_id">

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">F.I.SH</label>
                        <input type="text" name="name" id="edit_name" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none transition-all placeholder-slate-600" required>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Login</label>
                            <input type="text" name="login" id="edit_login" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-amber-500 outline-none transition-all placeholder-slate-600" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Parol (agar o'zgartirilsa)</label>
                            <input type="text" name="password" id="edit_password" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-amber-500 outline-none transition-all placeholder-slate-600" placeholder="Bo'sh qoldiring">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Jins</label>
                            <select name="gender" id="edit_gender" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-amber-500 outline-none appearance-none cursor-pointer">
                                <option value="Erkak">Erkak</option>
                                <option value="Ayol">Ayol</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Tug'ilgan sana</label>
                            <input type="date" name="birth_date" id="edit_birth" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-amber-500 outline-none [color-scheme:dark]" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase mb-2">Rol</label>
                        <select name="role" id="edit_role" class="w-full bg-dark-900 border border-white/10 text-white rounded-lg px-4 py-3 focus:border-amber-500 outline-none appearance-none cursor-pointer">
                            <option value="user">Talaba</option>
                            <option value="teacher">O'qituvchi</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="p-6 border-t border-white/5 flex justify-end gap-3 bg-dark-900/50 rounded-b-2xl">
                    <button type="submit" class="px-6 py-2.5 bg-amber-600 hover:bg-amber-500 text-white rounded-lg shadow-lg shadow-amber-500/25 transition-all font-medium">Yangilash</button>
                </div>
            </form>
        </div>

    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle'); // Note: In this HTML we didn't include the toggle button in header for brevity but logic exists
        const modalOverlay = document.getElementById('modalOverlay');
        const modals = ['addUserModal', 'editUserModal'];

        function toggleSidebar() {
            // Sidebar toggle logic if needed
            const sb = document.querySelector('aside');
            sb.classList.toggle('w-20');
            sb.classList.toggle('w-64');
            sb.classList.toggle('items-center');
        }

        function openModal(id) {
            modalOverlay.classList.remove('hidden');
            // Trigger reflow for transition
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

        function editUser(user) {
            document.getElementById('edit_id').value = user.id;
            document.getElementById('edit_name').value = user.name;
            document.getElementById('edit_login').value = user.login;
            document.getElementById('edit_gender').value = user.gender;
            document.getElementById('edit_birth').value = user.birth_date;
            document.getElementById('edit_role').value = user.role;
            openModal('editUserModal');
        }

        function deleteItem(url, type) {
            Swal.fire({
                title: 'Ishonchingiz komilmi?',
                text: `${type} o'chirilsa, qayta tiklab bo'lmaydi!`,
                icon: 'warning',
                background: '#151725',
                color: '#e2e8f0',
                showCancelButton: true,
                confirmButtonColor: '#6366f1',
                cancelButtonColor: '#334155',
                confirmButtonText: 'Ha, o\'chirish',
                cancelButtonText: 'Yo\'q',
                customClass: {
                    popup: 'glass-panel'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        }
    </script>
</body>
</html>