<?php
// Barcha xatolarni ko'rsatish
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../config/db.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login = trim($_POST['login']);
    $parol = trim($_POST['password']);
    
    // reCAPTCHA tekshiruvi olib tashlandi
    if (!empty($login) && !empty($parol)) {

        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE login = ?");
        if (!$stmt) {
            die("SQL xato: " . $conn->error); 
        }

        $stmt->bind_param("s", $login); 
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $name, $db_password, $role);
            $stmt->fetch();

            // ✅ PAROL TEKSHIRISH (Hash + Plain text)
            $password_valid = false;
            
            // 1. Hash parolni tekshirish (yangi usul)
            if (password_verify($parol, $db_password)) {
                $password_valid = true;
            } 
            // 2. Plain text tekshirish (eski usul - muvaqqat)
            elseif ($parol === $db_password) {
                $password_valid = true;
                
                // Eski parolni hash ga o'tkazish
                $new_hash = password_hash($parol, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->bind_param("si", $new_hash, $id);
                $update->execute();
                $update->close();
            }

            // ✅ PAROL TO'G'RI BO'LSA
            if ($password_valid) {
                $_SESSION['user_id'] = $id;
                $_SESSION['user_name'] = $name;
                $_SESSION['role'] = $role; 
                
                if ($role === 'teacher' || $role === 'admin') {
                    header("Location: /teacher");
                } else {
                    header("Location: /dashboard");
                }
                exit;
            } else {
                $error_message = "Login yoki parol noto'g'ri!";
            }
        } else {
            $error_message = "Login yoki parol noto'g'ri!";
        }
        $stmt->close();
    } else {
        $error_message = "Iltimos, barcha maydonlarni to'ldiring!";
    }
}
?>
<!DOCTYPE html>
<html lang="uz" dir="ltr">
<head>
    <meta charset="utf-8">
    <title>Milliy Ta'lim Platformasi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,500;8..60,600;8..60,700&family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #F7F8FA;
            --ink: #16213E;
            --ink-muted: #5B6478;
            --navy: #1C2B4A;
            --navy-deep: #0B1220;
            --navy-mid: #16233F;
            --gold: #C89B4A;
            --gold-bright: #E0B45E;
            --gold-soft: rgba(200, 155, 74, 0.14);
            --line: #E3E6EC;
            --error: #B3261E;
            --font-display: 'Source Serif 4', Georgia, serif;
            --font-body: 'IBM Plex Sans', sans-serif;
            --font-mono: 'IBM Plex Mono', monospace;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: var(--font-body); }

        html, body { height: 100%; }

        body {
            background: var(--navy-deep);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            color: var(--ink);
            position: relative;
            overflow-x: hidden;
        }

        /* Ambient dotted grid + soft glow, evoking a scored answer sheet */
        body::before {
            content: '';
            position: fixed; inset: 0;
            background-image: radial-gradient(circle, rgba(255,255,255,0.06) 1.3px, transparent 1.3px);
            background-size: 28px 28px;
            pointer-events: none;
        }
        body::after {
            content: '';
            position: fixed;
            top: -20%; left: -10%;
            width: 60vw; height: 60vw;
            background: radial-gradient(circle, rgba(200,155,74,0.16), transparent 65%);
            pointer-events: none;
        }

        .stage {
            position: relative;
            max-width: 1080px;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr;
        }

        /* ===== WELCOME / SEAL PANEL ===== */
        .welcome-section {
            position: relative;
            background: linear-gradient(160deg, var(--navy-mid) 0%, var(--navy-deep) 100%);
            color: #fff;
            padding: 52px 34px 60px;
            border-radius: 18px 18px 0 0;
            overflow: hidden;
            animation: fadeUp 0.7s ease both;
        }
        .welcome-section::before {
            content: 'MTP-01 · RASMIY KIRISH SHAKLI';
            position: absolute;
            top: 24px; left: 34px;
            font-family: var(--font-mono);
            font-size: 0.6rem;
            letter-spacing: 0.14em;
            color: rgba(255,255,255,0.4);
        }

        .seal {
            width: 92px; height: 92px;
            margin: 20px auto 22px;
            animation: sealIn 0.9s cubic-bezier(0.16, 1, 0.3, 1) 0.15s both;
        }
        .seal circle.ring-outer { stroke: var(--gold); stroke-width: 1.4; fill: none; opacity: 0.65; }
        .seal circle.ring-inner { stroke: var(--gold); stroke-width: 1; fill: rgba(200,155,74,0.08); }
        .seal .tick { stroke: var(--gold); stroke-width: 1.2; opacity: 0.7; }
        .seal .check { stroke: var(--gold-bright); stroke-width: 3.5; fill: none; stroke-linecap: round; stroke-linejoin: round; }

        .welcome-section h1 {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: clamp(1.7rem, 4.2vw, 2.35rem);
            text-align: center;
            margin-bottom: 14px;
            line-height: 1.28;
        }

        .welcome-section > p {
            font-size: clamp(0.92rem, 1.5vw, 1rem);
            line-height: 1.7;
            text-align: center;
            max-width: 480px;
            margin: 0 auto 32px;
            color: #A8B0C4;
        }

        .features {
            display: grid;
            grid-template-columns: 1fr;
            gap: 14px;
            max-width: 480px;
            margin: 0 auto;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px 16px;
            background: rgba(255,255,255,0.035);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px;
            animation: fadeUp 0.6s ease both;
        }
        .feature:nth-child(1) { animation-delay: 0.25s; }
        .feature:nth-child(2) { animation-delay: 0.35s; }
        .feature:nth-child(3) { animation-delay: 0.45s; }

        .feature .mark {
            width: 34px; height: 34px;
            border-radius: 50%;
            border: 1.4px solid var(--gold);
            color: var(--gold-bright);
            font-family: var(--font-mono);
            font-weight: 600;
            font-size: 0.82rem;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .feature-text h4 {
            font-family: var(--font-display);
            font-size: 0.98rem;
            margin-bottom: 3px;
            font-weight: 600;
            color: #fff;
        }
        .feature-text p { font-size: 0.82rem; color: #8993AC; }

        /* ===== LOGIN CARD (floats up over the seal panel) ===== */
        .login-section {
            position: relative;
            background: #fff;
            margin: -26px 18px 0;
            padding: 40px 30px 34px;
            border-radius: 16px;
            box-shadow: 0 30px 60px -24px rgba(11, 18, 32, 0.45);
            border: 1px solid var(--line);
            animation: fadeUp 0.7s ease 0.2s both;
        }
        .login-section::before {
            content: '';
            position: absolute; top: 0; left: 24px; right: 24px; height: 3px;
            background: linear-gradient(90deg, var(--gold), transparent 70%);
            border-radius: 0 0 3px 3px;
        }

        .logo { text-align: center; margin-bottom: 24px; }
        .logo h2 {
            font-family: var(--font-display);
            font-size: clamp(1.6rem, 3.5vw, 1.95rem);
            color: var(--navy);
            font-weight: 700;
        }
        .logo p { color: var(--ink-muted); font-size: 0.9rem; margin-top: 6px; }

        .form-container { width: 100%; max-width: 420px; margin: 0 auto; }

        .user-types {
            display: flex;
            gap: 10px;
            margin: 4px 0 24px;
        }
        .user-type {
            flex: 1;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            padding: 12px 8px;
            border-radius: 8px;
            background: var(--bg);
            border: 1px solid var(--line);
            transition: all 0.25s;
        }
        .user-type i { font-size: 1rem; color: var(--navy); }
        .user-type p { font-size: 0.78rem; font-weight: 600; color: var(--ink-muted); letter-spacing: 0.02em; }

        .input-group {
            position: relative;
            margin-bottom: 24px;
        }

        .input-group i {
            position: absolute;
            left: 4px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ink-muted);
            font-size: 0.95rem;
            z-index: 2;
        }

        .input-group input {
            width: 100%;
            padding: 12px 8px 12px 30px;
            border: none;
            border-bottom: 1.6px solid var(--line);
            font-size: 1rem;
            transition: all 0.25s;
            background: transparent;
            color: var(--ink);
        }

        .input-group input:focus {
            border-bottom-color: var(--navy);
            outline: none;
        }

        .input-group label {
            position: absolute;
            left: 30px;
            top: 50%;
            transform: translateY(-50%);
            color: #98A0B3;
            font-size: 1rem;
            transition: all 0.25s;
            pointer-events: none;
        }

        .input-group input:focus + label,
        .input-group input:not(:placeholder-shown) + label {
            top: -14px;
            left: 4px;
            font-size: 0.76rem;
            color: var(--navy);
            font-weight: 600;
            letter-spacing: 0.03em;
        }

        .submit-btn {
            background: var(--navy);
            color: white;
            border: none;
            padding: 15px;
            width: 100%;
            border-radius: 8px;
            font-size: 0.98rem;
            font-weight: 600;
            letter-spacing: 0.2px;
            cursor: pointer;
            transition: all 0.25s;
            margin-top: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .submit-btn:hover { background: var(--navy-deep); transform: translateY(-1px); box-shadow: 0 10px 22px -10px rgba(28,43,74,0.5); }

        .options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            font-size: 0.85rem;
            flex-wrap: wrap;
            gap: 10px;
        }
        .remember { display: flex; align-items: center; white-space: nowrap; }
        .forgot-password { color: var(--navy); text-decoration: none; font-weight: 600; }
        .forgot-password:hover { color: var(--gold); }

        .register-link {
            text-align: center;
            margin-top: 26px;
            padding-top: 20px;
            border-top: 1px dashed var(--line);
        }
        .register-link p { color: var(--ink-muted); font-size: 0.92rem; }
        .register-link a { color: var(--navy); text-decoration: none; font-weight: 700; }
        .register-link a:hover { color: var(--gold); }

        .error-message {
            background: #FBEBEA;
            color: var(--error);
            padding: 12px 15px;
            border-radius: 8px;
            margin-top: 20px;
            border-left: 3px solid var(--error);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.92rem;
        }

        .copyright {
            text-align: center;
            margin-top: 34px;
            color: #A8AFC0;
            font-size: 0.78rem;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes sealIn {
            from { opacity: 0; transform: scale(0.7) rotate(-8deg); }
            to { opacity: 1; transform: scale(1) rotate(0deg); }
        }

        @media (min-width: 860px) {
            .stage {
                grid-template-columns: 1.05fr 0.95fr;
                align-items: stretch;
            }
            .welcome-section {
                border-radius: 18px 0 0 18px;
                padding: 60px 48px;
            }
            .welcome-section::before { left: 48px; }
            .welcome-section h1, .welcome-section > p { text-align: left; margin-left: 0; }
            .features { margin-left: 0; }
            .seal { margin: 0 0 26px; }

            .login-section {
                margin: 40px -18px 40px 0;
                border-radius: 16px;
                padding: 52px 46px;
                display: flex;
                flex-direction: column;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            body { padding: 20px 12px; }
            .welcome-section { padding: 40px 22px 48px; border-radius: 16px 16px 0 0; }
            .login-section { margin: -22px 10px 0; padding: 32px 22px 28px; }
            .options { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
    <div class="stage">
        <div class="welcome-section">
            <svg class="seal" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <circle class="ring-outer" cx="50" cy="50" r="46"/>
                <circle class="ring-inner" cx="50" cy="50" r="37"/>
                <g class="tick">
                    <line x1="50" y1="6" x2="50" y2="13"/>
                    <line x1="50" y1="87" x2="50" y2="94"/>
                    <line x1="6" y1="50" x2="13" y2="50"/>
                    <line x1="87" y1="50" x2="94" y2="50"/>
                    <line x1="18.5" y1="18.5" x2="23.5" y2="23.5"/>
                    <line x1="76.5" y1="76.5" x2="81.5" y2="81.5"/>
                    <line x1="81.5" y1="18.5" x2="76.5" y2="23.5"/>
                    <line x1="23.5" y1="76.5" x2="18.5" y2="81.5"/>
                </g>
                <path class="check" d="M34 51 L45 62 L67 38"/>
            </svg>

            <h1>Milliy Ta'lim Platformasiga Xush Kelibsiz</h1>
            <p>Abituriyentlar, o'quvchilar va o'qituvchilar uchun interaktiv testlar va o'quv materiallaridan foydalaning.</p>
            
            <div class="features">
                <div class="feature">
                    <div class="mark">A</div>
                    <div class="feature-text">
                        <h4>Interaktiv Testlar</h4>
                        <p>Har xil fanlar bo'yicha testlar va imtihonlar</p>
                    </div>
                </div>
                <div class="feature">
                    <div class="mark">B</div>
                    <div class="feature-text">
                        <h4>Natijalarni Kuzatish</h4>
                        <p>O'z natijalaringizni va rivojlanishingizni kuzating</p>
                    </div>
                </div>
                <div class="feature">
                    <div class="mark">C</div>
                    <div class="feature-text">
                        <h4>O'qituvchilar Bilan Bog'lanish</h4>
                        <p>O'qituvchilar bilan bevosita aloqa qilish imkoniyati</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="login-section">
            <div class="logo">
                <h2>Milliy Ta'lim</h2>
                <p>Bilim - kelajagingiz kaliti</p>
            </div>

            <div class="form-container">
                <div class="user-types">
                    <div class="user-type">
                        <i class="fas fa-user-graduate"></i>
                        <p>Abituriyent</p>
                    </div>
                    <div class="user-type">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <p>O'qituvchi</p>
                    </div>
                </div>

                <form action="index.php" method="POST">
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="login" id="login" placeholder=" " required>
                        <label for="login">Login</label>
                    </div>

                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" placeholder=" " required>
                        <label for="password">Parol</label>
                    </div>

                    <div class="options">
                        <div class="remember">
                            <input type="checkbox" id="remember">
                            <label for="remember" style="position:static; padding-left:5px; color:var(--ink-muted); font-size:0.85rem;">Meni eslab qol</label>
                        </div>
                        <a href="#" class="forgot-password">Parolni unutdingizmi?</a>
                    </div>

                    <button type="submit" class="submit-btn">
                        <i class="fas fa-sign-in-alt"></i> Tizimga Kirish
                    </button>

                    <?php if (isset($error_message)): ?>
                        <div class="error-message">
                            <i class="fas fa-exclamation-circle"></i>
                            <?= htmlspecialchars($error_message) ?>
                        </div>
                    <?php endif; ?>
                </form>

                <div class="register-link">
                    <p>Hisobingiz yo'qmi? <a href="../register/"><strong>Ro'yxatdan o'tish</strong></a></p>
                </div>

                <div class="copyright">
                    <p>&copy; 2026 Baxriddinovich. Barcha huquqlar himoyalangan.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.input-group input');
            
            inputs.forEach(input => {
                // Sahifa yuklanganda input to'la bo'lsa labelni tepaga chiqarish
                if(input.value.trim() !== '') {
                    input.classList.add('has-value');
                }
                
                input.addEventListener('blur', function() {
                    if(this.value.trim() !== '') {
                        this.classList.add('has-value');
                    } else {
                        this.classList.remove('has-value');
                    }
                });
            });

            const form = document.querySelector('form');
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('.submit-btn');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Kirish...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>