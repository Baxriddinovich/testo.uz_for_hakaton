<?php
include_once '../config/db.php';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $login = trim($_POST["login"]);
    $gender = $_POST["gender"];
    $region = $_POST["region"]; 
    $birth_date = $_POST["birth_date"];
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // reCAPTCHA tekshiruvi olib tashlandi
    if ($password !== $confirm_password) {
        $error_message = "Parollar mos emas!";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE login = ?");
        if (!$stmt) {
            die("Prepare error: " . $conn->error);
        }
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error_message = "Bu login allaqachon mavjud!";
            $stmt->close();
        } else {
            $stmt->close();
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, login, gender, region, birth_date, password) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                die("Prepare error: " . $conn->error);
            }
            $stmt->bind_param("ssssss", $name, $login, $gender, $region, $birth_date, $hashed_password);

            if ($stmt->execute()) {
                header("Location: ../../login");
                exit;
            } else {
                $error_message = "Xatolik yuz berdi: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ro'yxatdan o'tish - Milliy Ta'lim</title>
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
            --success: #1F7A4D;
            --warn: #B8862F;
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
            align-items: flex-start;
            padding: 40px 20px;
            color: var(--ink);
            position: relative;
            overflow-x: hidden;
        }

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
            top: -18%; right: -12%;
            width: 55vw; height: 55vw;
            background: radial-gradient(circle, rgba(200,155,74,0.15), transparent 65%);
            pointer-events: none;
        }

        .stage {
            position: relative;
            max-width: 1120px;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr;
            margin: 20px auto;
        }

        /* ===== INFO / SEAL PANEL ===== */
        .info-section {
            position: relative;
            background: linear-gradient(160deg, var(--navy-mid) 0%, var(--navy-deep) 100%);
            color: #fff;
            padding: 46px 30px 52px;
            border-radius: 18px 18px 0 0;
            overflow: hidden;
            animation: fadeUp 0.7s ease both;
        }
        .info-section::before {
            content: 'MTP-02 · YANGI HISOB ARIZASI';
            position: absolute;
            top: 22px; left: 30px;
            font-family: var(--font-mono);
            font-size: 0.58rem;
            letter-spacing: 0.14em;
            color: rgba(255,255,255,0.4);
        }

        .seal {
            width: 78px; height: 78px;
            margin: 16px auto 20px;
            animation: sealIn 0.9s cubic-bezier(0.16, 1, 0.3, 1) 0.15s both;
        }
        .seal circle.ring-outer { stroke: var(--gold); stroke-width: 1.4; fill: none; opacity: 0.65; }
        .seal circle.ring-inner { stroke: var(--gold); stroke-width: 1; fill: rgba(200,155,74,0.08); }
        .seal .tick { stroke: var(--gold); stroke-width: 1.2; opacity: 0.7; }
        .seal .plus { stroke: var(--gold-bright); stroke-width: 3.5; fill: none; stroke-linecap: round; }

        .info-section h1 {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: clamp(1.5rem, 4vw, 2.05rem);
            text-align: center;
            margin-bottom: 12px;
            line-height: 1.3;
        }

        .info-section > p {
            font-size: clamp(0.9rem, 1.5vw, 0.98rem);
            line-height: 1.65;
            text-align: center;
            max-width: 480px;
            margin: 0 auto 26px;
            color: #A8B0C4;
        }

        .benefits {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            max-width: 480px;
            margin: 0 auto;
        }

        .benefit {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 13px 16px;
            background: rgba(255,255,255,0.035);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px;
            animation: fadeUp 0.6s ease both;
        }
        .benefit:nth-child(1) { animation-delay: 0.25s; }
        .benefit:nth-child(2) { animation-delay: 0.35s; }
        .benefit:nth-child(3) { animation-delay: 0.45s; }

        .benefit i {
            width: 34px; height: 34px;
            border-radius: 50%;
            border: 1.4px solid var(--gold);
            color: var(--gold-bright);
            font-size: 0.9rem;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .benefit-text h4 {
            font-family: var(--font-display);
            font-size: 0.95rem;
            margin-bottom: 3px;
            font-weight: 600;
            color: #fff;
        }
        .benefit-text p { font-size: 0.8rem; color: #8993AC; }

        /* ===== REGISTER CARD ===== */
        .register-section {
            position: relative;
            background: #fff;
            margin: -26px 16px 0;
            padding: 36px 26px 30px;
            border-radius: 16px;
            box-shadow: 0 30px 60px -24px rgba(11, 18, 32, 0.45);
            border: 1px solid var(--line);
            animation: fadeUp 0.7s ease 0.2s both;
        }
        .register-section::before {
            content: '';
            position: absolute; top: 0; left: 24px; right: 24px; height: 3px;
            background: linear-gradient(90deg, var(--gold), transparent 70%);
            border-radius: 0 0 3px 3px;
        }

        .logo { text-align: center; margin-bottom: 22px; }
        .logo h2 {
            font-family: var(--font-display);
            font-size: clamp(1.45rem, 3.2vw, 1.7rem);
            color: var(--navy);
            font-weight: 700;
        }
        .logo p { color: var(--ink-muted); font-size: 0.88rem; margin-top: 6px; }

        .form-container { width: 100%; max-width: 460px; margin: 0 auto; }

        .input-group {
            position: relative;
            margin-bottom: 22px;
        }

        .input-group i.left-icon {
            position: absolute;
            left: 4px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ink-muted);
            font-size: 0.92rem;
            z-index: 2;
        }

        .input-group input,
        .input-group select {
            width: 100%;
            padding: 12px 8px 12px 30px;
            border: none;
            border-bottom: 1.6px solid var(--line);
            font-size: 1rem;
            transition: all 0.25s;
            background: transparent;
            color: var(--ink);
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            border-radius: 0;
        }

        .input-group select { cursor: pointer; padding-left: 8px; padding-right: 26px; }

        .select-arrow {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ink-muted);
            pointer-events: none;
            font-size: 0.8rem;
        }

        .input-group input:focus,
        .input-group select:focus {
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
        .input-group:has(select) label { left: 8px; }

        .input-group input:focus + label,
        .input-group input:not(:placeholder-shown) + label,
        .input-group select:focus + label,
        .input-group select:valid + label {
            top: -14px;
            left: 4px !important;
            font-size: 0.74rem;
            color: var(--navy);
            font-weight: 600;
            letter-spacing: 0.03em;
        }

        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        .password-strength {
            margin-top: -10px;
            margin-bottom: 18px;
            font-size: 0.82rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .strength-bar {
            flex: 1;
            height: 4px;
            background: var(--line);
            border-radius: 3px;
            overflow: hidden;
        }
        .strength-fill {
            height: 100%;
            width: 0%;
            background: var(--error);
            border-radius: 3px;
            transition: all 0.3s;
        }
        .strength-text { color: var(--ink-muted); font-weight: 500; min-width: 92px; text-align: right; font-size: 0.78rem; }

        .match-text { font-size: 0.8rem; margin: -10px 0 18px; color: var(--ink-muted); }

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

        .login-link {
            text-align: center;
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px dashed var(--line);
        }
        .login-link p { color: var(--ink-muted); font-size: 0.9rem; }
        .login-link a { color: var(--navy); text-decoration: none; font-weight: 700; }
        .login-link a:hover { color: var(--gold); }

        .error-message {
            background: #FBEBEA;
            color: var(--error);
            padding: 12px 15px;
            border-radius: 8px;
            margin-top: 18px;
            border-left: 3px solid var(--error);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .copyright {
            text-align: center;
            margin-top: 28px;
            color: #A8AFC0;
            font-size: 0.76rem;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes sealIn {
            from { opacity: 0; transform: scale(0.7) rotate(-8deg); }
            to { opacity: 1; transform: scale(1) rotate(0deg); }
        }

        /* ===== RESPONSIVE ===== */
        @media (min-width: 900px) {
            .stage {
                grid-template-columns: 0.85fr 1.15fr;
                align-items: stretch;
            }
            .info-section {
                border-radius: 18px 0 0 18px;
                padding: 56px 44px;
            }
            .info-section::before { left: 44px; }
            .info-section h1, .info-section > p { text-align: left; margin-left: 0; }
            .benefits { margin-left: 0; }
            .seal { margin: 0 0 24px; }

            .register-section {
                margin: 32px -16px 32px 0;
                border-radius: 16px;
                padding: 48px 50px;
                display: flex;
                flex-direction: column;
                justify-content: center;
                max-height: none;
            }
        }

        @media (max-width: 640px) {
            body { padding: 20px 12px; align-items: flex-start; }
            .info-section { padding: 36px 20px 44px; border-radius: 16px 16px 0 0; }
            .register-section { margin: -22px 8px 0; padding: 30px 18px 26px; }
            .row-2 { grid-template-columns: 1fr; gap: 0; }
        }

        @media (max-width: 380px) {
            .logo h2 { font-size: 1.3rem; }
        }
    </style>
</head>

<body>
    <div class="stage">
        <div class="info-section">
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
                <path class="plus" d="M50 34 L50 66 M34 50 L66 50"/>
            </svg>

            <h1>Milliy Ta'lim Platformasida Ro'yxatdan O'ting</h1>
            <p>Bilim olish sari birinchi qadamni qo'ying. Abituriyentlar, o'quvchilar va ta'lim oluvchilar uchun maxsus platformamizda hisob oching.</p>

            <div class="benefits">
                <div class="benefit">
                    <i class="fas fa-book-open"></i>
                    <div class="benefit-text">
                        <h4>Zamonaviy O'quv Materiallari</h4>
                        <p>Har xil fanlar bo'yicha yangi o'quv materiallari</p>
                    </div>
                </div>
                <div class="benefit">
                    <i class="fas fa-tasks"></i>
                    <div class="benefit-text">
                        <h4>Interaktiv Testlar</h4>
                        <p>O'z bilimingizni sinab ko'ring va natijalaringizni kuzating</p>
                    </div>
                </div>
                <div class="benefit">
                    <i class="fas fa-chart-bar"></i>
                    <div class="benefit-text">
                        <h4>Rivojlanishni Kuzatish</h4>
                        <p>O'z rivojlanishingizni grafiklar orqali kuzatib boring</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="register-section">
            <div class="logo">
                <h2>Yangi Hisob Ochish</h2>
                <p>Quyidagi maydonlarni to'ldiring</p>
            </div>

            <form action="index.php" method="POST" class="form-container" id="registerForm">
                <div class="input-group">
                    <i class="fas fa-user left-icon"></i>
                    <input type="text" name="name" id="name" placeholder=" " required>
                    <label for="name">To'liq Ismingiz</label>
                </div>

                <div class="input-group">
                    <i class="fas fa-at left-icon"></i>
                    <input type="text" name="login" id="login" placeholder=" " required>
                    <label for="login">Login Tanlang</label>
                </div>

                <div class="row-2">
                    <div class="input-group">
                        <select name="gender" id="gender" required>
                            <option value="" selected disabled>Jins</option>
                            <option value="Erkak">Erkak</option>
                            <option value="Ayol">Ayol</option>
                        </select>
                        <i class="fas fa-chevron-down select-arrow"></i>
                        <label for="gender">Jins</label>
                    </div>
                    <div class="input-group">
                        <select name="region" id="region" required>
                            <option value="" selected disabled>Viloyat</option>
                            <option value="Toshkent sh.">Toshkent sh.</option>
                            <option value="Toshkent vil.">Toshkent vil.</option>
                            <option value="Samarqand">Samarqand</option>
                            <option value="Andijon">Andijon</option>
                            <option value="Farg'ona">Farg'ona</option>
                            <option value="Namangan">Namangan</option>
                            <option value="Buxoro">Buxoro</option>
                            <option value="Navoiy">Navoiy</option>
                            <option value="Qashqadaryo">Qashqadaryo</option>
                            <option value="Surxondaryo">Surxondaryo</option>
                            <option value="Jizzax">Jizzax</option>
                            <option value="Sirdaryo">Sirdaryo</option>
                            <option value="Xorazm">Xorazm</option>
                            <option value="Qoraqalpog'iston">Qoraqalpog'iston R.</option>
                        </select>
                        <i class="fas fa-chevron-down select-arrow"></i>
                        <label for="region">Viloyat</label>
                    </div>
                </div>

                <div class="input-group">
                    <i class="fas fa-birthday-cake left-icon"></i>
                    <input type="date" name="birth_date" id="birth_date" required>
                    <label for="birth_date">Tug'ilgan Sana</label>
                </div>

                <div class="input-group">
                    <i class="fas fa-lock left-icon"></i>
                    <input type="password" name="password" id="password" required onkeyup="checkPasswordStrength()">
                    <label for="password">Parol</label>
                </div>

                <div class="password-strength">
                    <div class="strength-bar">
                        <div class="strength-fill" id="strengthFill"></div>
                    </div>
                    <div class="strength-text" id="strengthText">Parol kuchi</div>
                </div>

                <div class="input-group">
                    <i class="fas fa-lock left-icon"></i>
                    <input type="password" name="confirm_password" id="confirm_password" required onkeyup="checkPasswordMatch()">
                    <label for="confirm_password">Takrorlang</label>
                </div>

                <div class="match-text" id="matchText">Parol mosligi</div>

                <button type="submit" class="submit-btn" id="submitBtn">
                    <i class="fas fa-user-plus"></i> Ro'yxatdan O'tish
                </button>

                <?php if (isset($error_message) && $error_message): ?>
                    <div class="error-message" id="phpError">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
                    </div>
                <?php endif; ?>
            </form>
            
            <div class="login-link">
                <p>Allaqachon hisobingiz bormi? <a href="../../index.php"><strong>Tizimga Kirish</strong></a></p>
            </div>

            <div class="copyright">
                <p>&copy; 2026 Milliy Ta'lim Platformasi. Barcha huquqlar himoyalangan.</p>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('registerForm');
    const submitBtn = document.getElementById('submitBtn');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');

    // Float label fix
    const inputs = document.querySelectorAll('.input-group input, .input-group select');
    inputs.forEach(input => {
        const updateLabel = () => {
            let label = input.tagName === 'SELECT' ? input.parentElement.querySelector('label') : input.nextElementSibling;
            if (!label) return;
            if (input.value.trim() !== '') {
                label.style.top = '-14px'; label.style.left = '4px'; label.style.fontSize = '0.74rem'; label.style.color = '#1C2B4A'; label.style.fontWeight = '600';
            } else {
                label.style.top = '50%'; label.style.left = (input.tagName === 'SELECT' ? '8px' : '30px'); label.style.fontSize = '1rem'; label.style.color = '#98A0B3'; label.style.fontWeight = 'normal';
            }
        };
        input.addEventListener('input', updateLabel);
        input.addEventListener('change', updateLabel);
        updateLabel();
    });

    form.addEventListener('submit', function (e) {
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;

        if (password !== confirmPassword) {
            e.preventDefault();
            alert("Parollar mos emas!");
            return;
        }

        if (password.length < 6) {
            e.preventDefault();
            alert("Parol kamida 6 ta belgidan iborat bo'lishi kerak!");
            return;
        }

        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Yuklanmoqda...';
        submitBtn.disabled = true;
    });
});

function checkPasswordStrength() {
    const password = document.getElementById('password').value;
    const fill = document.getElementById('strengthFill');
    const text = document.getElementById('strengthText');
    let strength = 0;

    if (password.length >= 6) strength += 20;
    if (password.length >= 8) strength += 20;
    if (/[A-Z]/.test(password)) strength += 20;
    if (/[0-9]/.test(password)) strength += 20;
    if (/[^A-Za-z0-9]/.test(password)) strength += 20;

    let color = '#B3261E';
    let label = 'Zaif';

    if (strength >= 80) { color = '#1F7A4D'; label = 'Kuchli'; }
    else if (strength >= 60) { color = '#B8862F'; label = "O'rtacha"; }

    fill.style.width = strength + '%';
    fill.style.backgroundColor = color;
    text.textContent = label + ' parol';
    text.style.color = color;
}

function checkPasswordMatch() {
    const pass = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const el = document.getElementById('matchText');

    if (!confirm) { el.textContent = 'Parol mosligi'; el.style.color = '#5B6478'; }
    else if (pass === confirm) { el.innerHTML = 'Parollar mos'; el.style.color = '#1F7A4D'; }
    else { el.innerHTML = 'Parollar mos emas'; el.style.color = '#B3261E'; }
}
</script>
</body>
</html>