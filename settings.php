<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
session_start();

require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['update_profile'])) {
        $name = htmlspecialchars(trim($_POST['name']));

        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['avatar']['name'];
            $filetype = $_FILES['avatar']['type'];
            $filesize = $_FILES['avatar']['size'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (in_array($ext, $allowed) && $filesize < 5000000) {
                $new_filename = "avatar_" . $user_id . "_" . time() . "." . $ext;

                if (!file_exists('uploads')) {
                    mkdir('uploads', 0777, true);
                }

                if (move_uploaded_file($_FILES['avatar']['tmp_name'], 'uploads/' . $new_filename)) {

                    $stmt = $conn->prepare("UPDATE users SET name = ?, avatar = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $name, $new_filename, $user_id);
                } else {
                    $error = "Rasm yuklashda xatolik yuz berdi.";
                }
            } else {
                $error = "Faqat JPG, PNG formatdagi rasmlar (max 5MB) ruxsat etiladi.";
            }
        } else {
            $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $name, $user_id);
        }

        if (!$error) {
            if ($stmt->execute()) {
                $message = "Profil ma'lumotlari muvaffaqiyatli saqlandi!";
            } else {
                $error = "Ma'lumotlar bazasida xatolik.";
            }
        }
    }
    if (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            $error = "Yangi parollar mos kelmadi.";
        } elseif (strlen($new_password) < 6) {
            $error = "Parol kamida 6 ta belgidan iborat bo'lishi kerak.";
        } else {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $res = $stmt->get_result()->fetch_assoc();

            if (password_verify($current_password, $res['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $hashed_password, $user_id);

                if ($update_stmt->execute()) {
                    $message = "Parol muvaffaqiyatli o'zgartirildi!";
                }
            } else {
                $error = "Joriy parol noto'g'ri kiritildi.";
            }
        }
    }
}
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$user_name = $user['name'] ?? 'Foydalanuvchi';
$phone = $user['phone'] ?? 'Kiritilmagan';

if (!empty($user['avatar']) && file_exists('uploads/' . $user['avatar'])) {
    $avatar = 'uploads/' . $user['avatar'];
} else {
    $avatar = 'https://ui-avatars.com/api/?name=' . urlencode($user_name) . '&background=4361ee&color=fff&size=128';
}
?>

<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sozlamalar | EDU.UZ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary: #7209b7;
            --success: #4cc9f0;
            --dark: #111827;
            --light: #f8f9fa;
            --gray: #6c757d;
            --radius: 12px;
            --radius-lg: 20px;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        /* Sidebar styles */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(180deg, var(--dark) 0%, #1f2937 100%);
            z-index: 1000;
            padding: 1.5rem;
            color: white;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 2rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.875rem 1rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: var(--radius);
            margin-bottom: 0.5rem;
            transition: var(--transition);
        }

        .nav-link:hover,
        .nav-link.active {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }

        .main-content {
            margin-left: 280px;
            padding: 2rem;
        }

        /* Settings Specific Styles */
        .avatar-upload-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto;
        }

        .avatar-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: var(--shadow);
        }

        .avatar-edit-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 3px solid white;
            transition: var(--transition);
        }

        .avatar-edit-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.1);
        }

        .form-control {
            border-radius: var(--radius);
            padding: 0.75rem 1rem;
            border: 1px solid rgba(0, 0, 0, 0.1);
            background: rgba(255, 255, 255, 0.8);
        }

        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
            border-color: var(--primary);
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>

    <nav class="sidebar">
        <div class="brand">
            <i class="fas fa-graduation-cap"></i>
            <span>EDU.UZ</span>
        </div>
        <div class="nav-section">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="tests.php" class="nav-link">
                <i class="fas fa-book-open"></i> Testlar
            </a>
            <a href="my-results.php" class="nav-link">
                <i class="fas fa-chart-line"></i> Natijalarim
            </a>
            <a href="wallet.php" class="nav-link">
                <i class="fas fa-wallet"></i> Hamyon
            </a>
            <a href="settings.php" class="nav-link active">
                <i class="fas fa-cog"></i> Sozlamalar
            </a>
        </div>
    </nav>

    <main class="main-content">
        <h2 class="mb-4 fw-bold">Profil Sozlamalari</h2>
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show glass-card border-0 mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show glass-card border-0 mb-4" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="glass-card p-4 h-100">
                    <h4 class="fw-bold mb-4">Shaxsiy Ma'lumotlar</h4>

                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="text-center mb-4">
                            <div class="avatar-upload-container">
                                <img src="<?php echo htmlspecialchars($avatar); ?>" id="avatarPreview"
                                    class="avatar-preview" alt="Avatar">
                                <label for="avatarInput" class="avatar-edit-btn" title="Rasmni o'zgartirish">
                                    <i class="fas fa-camera"></i>
                                </label>
                                <input type="file" name="avatar" id="avatarInput" class="d-none" accept="image/*"
                                    onchange="previewImage(this)">
                            </div>
                            <div class="mt-2 text-muted small">JPG, PNG format (max 5MB)</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Ism va Familiya</label>
                            <input type="text" name="name" class="form-control"
                                value="<?php echo htmlspecialchars($user_name); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Telefon raqam (ID:
                                <?php echo $user_id; ?>)</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($phone); ?>"
                                disabled readonly>
                            <div class="form-text">Telefon raqamni o'zgartirish uchun adminga murojaat qiling.</div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" name="update_profile" class="btn btn-primary rounded-pill px-4">
                                <i class="fas fa-save me-2"></i> Saqlash
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Xavfsizlik Sozlamalari -->
            <div class="col-lg-6">
                <div class="glass-card p-4 h-100">
                    <h4 class="fw-bold mb-4"><i class="fas fa-shield-alt text-primary me-2"></i>Xavfsizlik</h4>

                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Joriy parol</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i
                                        class="fas fa-lock"></i></span>
                                <input type="password" name="current_password" class="form-control border-start-0"
                                    required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Yangi parol</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i
                                        class="fas fa-key"></i></span>
                                <input type="password" name="new_password" class="form-control border-start-0" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Yangi parolni
                                tasdiqlang</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i
                                        class="fas fa-check-circle"></i></span>
                                <input type="password" name="confirm_password" class="form-control border-start-0"
                                    required>
                            </div>
                        </div>

                        <div class="alert alert-info border-0 bg-opacity-10 small">
                            <i class="fas fa-info-circle me-1"></i> Parol kamida 6 ta belgidan iborat bo'lishi kerak.
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" name="update_password"
                                class="btn btn-warning text-white rounded-pill px-4">
                                <i class="fas fa-lock me-2"></i> Parolni yangilash
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    document.getElementById('avatarPreview').src = e.target.result;
                }

                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>

</body>

</html>