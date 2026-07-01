<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/db.php';

// Auth tekshiruvi
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

 $user_id = (int) $_SESSION['user_id'];
 $message = '';

// Foydalanuvchi ma'lumotlarini olish
 $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
 $stmt->bind_param("i", $user_id);
 $stmt->execute();
 $user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Foydalanuvchi topilmadi.");
}

// Ma'lumotlarni saqlash (POST so'rovi)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Oddiy misol uchun profil yangilash logikasi
    // Xavfsizlik uchun real loyihada 'prepared statements' va validatsiya ishlatilishi shart
    
    $new_name = $conn->real_escape_string($_POST['name']);
    $new_phone = $conn->real_escape_string($_POST['phone']);
    $new_email = $conn->real_escape_string($_POST['email']);
    
    $update_query = "UPDATE users SET name='$new_name', phone='$new_phone', email='$new_email' WHERE id=$user_id";
    
    if ($conn->query($update_query)) {
        $message = '<div class="alert alert-success">Ma\'lumotlar muvaffaqiyatli yangilandi!</div>';
        // Ma'lumotlarni qayta yuklash
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    } else {
        $message = '<div class="alert alert-danger">Xatolik yuz berdi.</div>';
    }
    
    // Avatar yuklash (agar fayl tanlangan bo'lsa)
    if (!empty($_FILES['avatar']['name'])) {
        $target_dir = "../uploads/avatars/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_name = time() . '_' . basename($_FILES["avatar"]["name"]);
        $target_file = $target_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Oddiy tekshirish
        if (in_array($imageFileType, ['jpg', 'png', 'jpeg', 'gif'])) {
            if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $target_file)) {
                $conn->query("UPDATE users SET avatar='$file_name' WHERE id=$user_id");
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sozlamalar | Testo.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary: #7209b7;
            --success: #4cc9f0;
            --dark: #111827;
            --light: #f8f9fa;
            --radius: 12px;
            --radius-lg: 20px;
            --transition: all 0.3s ease;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ========== SIDEBAR STYLES (YANGILANGAN) ========== */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(180deg, rgba(17, 24, 39, 0.98) 0%, rgba(31, 41, 55, 0.98) 100%);
            backdrop-filter: blur(12px);
            z-index: 1050;
            padding: 1.5rem;
            color: white;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .brand i {
            background: linear-gradient(135deg, var(--primary) 0%, var(--success) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 1.8rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 0.9rem 1.25rem;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 0.5rem;
            transition: var(--transition);
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.08);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: white;
            border-radius: 0 4px 4px 0;
        }
        
        .nav-link.text-danger { color: #f87171 !important; }
        .nav-link.text-danger:hover { background: rgba(248, 113, 113, 0.1); }

        /* --- Main Content --- */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1100;
            background: white;
            color: var(--dark);
            border: none;
            width: 45px; height: 45px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            cursor: pointer;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1040;
            opacity: 0;
            transition: opacity 0.3s;
            backdrop-filter: blur(2px);
        }
        
        .sidebar-overlay.active { display: block; opacity: 1; }

        /* --- Cards & Components --- */
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 2rem;
            margin-bottom: 1.5rem;
            transition: var(--transition);
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title i { color: var(--primary); }

        .form-label { font-weight: 600; font-size: 0.85rem; color: #4a5568; }
        
        .form-control {
            border: 1px solid #e2e8f0;
            border-radius: var(--radius);
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: var(--transition);
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .btn-save {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
        }

        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3); }

        /* Avatar Upload */
        .avatar-upload-wrapper {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .avatar-upload-btn {
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .avatar-upload-btn input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }

        /* Switch Toggle */
        .form-switch .form-check-input {
            width: 3em;
            height: 1.5em;
            cursor: pointer;
        }
        .form-switch .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        /* Danger Zone */
        .danger-zone {
            border: 1px solid #feb2b2;
            background: rgba(254, 226, 226, 0.5);
        }
        
        .btn-danger-soft {
            background: #fff5f5;
            color: #c53030;
            border: 1px solid #fed7d7;
        }
        .btn-danger-soft:hover {
            background: #c53030;
            color: white;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 4rem;
            }
            .menu-toggle { display: flex; align-items: center; justify-content: center; }
            
            .avatar-upload-wrapper { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>

    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar NAVBAR -->
    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <i class="fas fa-graduation-cap"></i>
            <span>Testo.uz</span>
        </div>

        <div class="nav flex-column">
            <a href="../dashboard" class="nav-link"><i class="fas fa-home"></i> Bosh sahifa</a>
            <a href="../block_test" class="nav-link"><i class="fas fa-file-alt"></i> Blok test</a>
            <a href="../tests" class="nav-link"><i class="fas fa-file-alt"></i> Testlar</a>
            <a href="../profile" class="nav-link"><i class="fas fa-user"></i> Profil</a>
            <a href="../wallet" class="nav-link"><i class="fas fa-wallet"></i> Hamyon</a>
            <a href="#" class="nav-link active"><i class="fas fa-cog"></i> Sozlamalar</a>
            <a href="../logout.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i> Chiqish</a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        
        <!-- Header -->
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Sozlamalar ⚙️</h4>
            <p class="text-muted mb-0 small">Profil va xavfsizlik sozlamalarini boshqarish</p>
        </div>

        <?php echo $message; ?>

        <div class="row g-4">
            <!-- Left Column: Profile Settings -->
            <div class="col-lg-8">
                <!-- Profile Info Form -->
                <form method="POST" enctype="multipart/form-data">
                    <div class="glass-card">
                        <h5 class="section-title"><i class="fas fa-user-circle"></i> Shaxsiy ma'lumotlar</h5>
                        
                        <!-- Avatar Upload -->
                        <div class="avatar-upload-wrapper">
                            <img src="../uploads/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" 
                                 onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['name']); ?>&background=4361ee&color=fff'" 
                                 class="avatar-preview" alt="Avatar" id="avatarPreview">
                            <div>
                                <div class="avatar-upload-btn btn btn-outline-primary btn-sm rounded-pill px-3">
                                    <i class="fas fa-camera me-1"></i> Rasmni o'zgartirish
                                    <input type="file" name="avatar" accept="image/*" onchange="previewAvatar(this)">
                                </div>
                                <small class="text-muted d-block mt-1">JPG, PNG (Max 2MB)</small>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Ism Familiya</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Telefon raqam</label>
                                <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+998 __ ___ __ __">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email manzil</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-save"><i class="fas fa-save me-2"></i> Saqlash</button>
                        </div>
                    </div>
                </form>

                <!-- Change Password -->
                <div class="glass-card">
                    <h5 class="section-title"><i class="fas fa-lock"></i> Parolni o'zgartirish</h5>
                    <form>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Joriy parol</label>
                                <input type="password" class="form-control" placeholder="••••••••">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Yangi parol</label>
                                <input type="password" class="form-control" placeholder="••••••••">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Parolni tasdiqlash</label>
                                <input type="password" class="form-control" placeholder="••••••••">
                            </div>
                        </div>
                        <div class="mt-4 text-end">
                            <button type="button" class="btn btn-save"><i class="fas fa-key me-2"></i> Parolni yangilash</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Preferences & Actions -->
            <div class="col-lg-4">
                <!-- Notifications -->
                <div class="glass-card">
                    <h5 class="section-title"><i class="fas fa-bell"></i> Bildirishnomalar</h5>
                    
                    <div class="form-check form-switch d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="fw-bold small">Email xabarlari</div>
                            <small class="text-muted">Yangiliklar va reklamalar</small>
                        </div>
                        <input class="form-check-input" type="checkbox" checked>
                    </div>

                    <div class="form-check form-switch d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="fw-bold small">SMS xabarlari</div>
                            <small class="text-muted">Muhim eslatmalar</small>
                        </div>
                        <input class="form-check-input" type="checkbox">
                    </div>

                    <div class="form-check form-switch d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold small">Push xabarlari</div>
                            <small class="text-muted">Brauzer orqali</small>
                        </div>
                        <input class="form-check-input" type="checkbox" checked>
                    </div>
                </div>

                <!-- Danger Zone -->
                <div class="glass-card danger-zone">
                    <h5 class="section-title text-danger"><i class="fas fa-exclamation-triangle"></i> Xavfli zona</h5>
                    <p class="small text-muted mb-3">
                        Hisobingizni o'chirish butunlay ma'lumotlarni yo'q qiladi. Bu amalni qaytarib bo'lmaydi.
                    </p>
                    <button class="btn btn-danger-soft w-100 rounded-pill">
                        <i class="fas fa-trash-alt me-2"></i> Hisobni o'chirish
                    </button>
                </div>
            </div>
        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // Avatar Preview Function
        function previewAvatar(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('avatarPreview').src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>