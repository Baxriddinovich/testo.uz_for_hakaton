<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>mock-exam.uz</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-dark: #0B0E14;
            --bg-card: #151A23;
            --primary: #6366F1;
            --primary-glow: rgba(99, 102, 241, 0.6);
            --accent: #ec4899;
            --accent-glow: rgba(236, 72, 153, 0.6);
            --text-main: #F8FAFC;
            --text-muted: #94A3B8;
            --gradient-main: linear-gradient(135deg, #4F46E5 0%, #ec4899 100%);
            --glass: rgba(255, 255, 255, 0.05);
            --border: rgba(255, 255, 255, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; scroll-behavior: smooth; -webkit-tap-highlight-color: transparent; }
        
        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            overflow-x: hidden;
            position: relative;
        }

        a { text-decoration: none; color: inherit; transition: 0.3s; }
        ul { list-style: none; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-dark); }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 5px; }
        .bg-animation {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            z-index: -1; overflow: hidden;
        }
        .orb {
            position: absolute; border-radius: 50%;
            filter: blur(80px); opacity: 0.3;
            animation: moveOrb 20s infinite alternate;
        }
        .orb-1 { top: -10%; left: -10%; width: 50vw; height: 50vw; background: var(--primary); }
        .orb-2 { bottom: -10%; right: -10%; width: 40vw; height: 40vw; background: var(--accent); animation-duration: 25s; }
        .orb-3 { top: 40%; left: 40%; width: 30vw; height: 30vw; background: #8b5cf6; animation-duration: 30s; }
        @keyframes moveOrb { 0% { transform: translate(0, 0); } 100% { transform: translate(50px, 100px); } }
        .container { max-width: 1280px; margin: 0 auto; padding: 0 20px; }
        .section-padding { padding: 80px 0; } /* Mobil uchun paddingni kamaytirdik */
        .text-gradient { background: var(--gradient-main); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .flex-center { display: flex; justify-content: center; align-items: center; }
        header {
            position: fixed; top: 0; left: 0; width: 100%;
            z-index: 1000; padding: 20px 0; transition: 0.4s;
            background: rgba(11, 14, 20, 0.8); /* Mobil uchun fon shaffofligini oshirdik */
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
        }
        .nav-content { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.5rem; font-weight: 800; display: flex; align-items: center; gap: 8px; z-index: 1001; }
        .logo i { color: var(--primary); font-size: 1.8rem; }
        .nav-menu { display: none; gap: 30px; }
        .nav-menu a { font-weight: 500; color: var(--text-muted); position: relative; }
        .nav-menu a:hover, .nav-menu a.active { color: var(--text-main); }
        .hamburger {
            display: block; font-size: 1.5rem; cursor: pointer; color: var(--text-main); z-index: 1001;
        }
        .mobile-menu {
            position: fixed; top: 0; right: -100%; width: 80%; height: 100vh;
            background: #151A23; z-index: 1000;
            padding: 100px 40px;
            box-shadow: -10px 0 30px rgba(0,0,0,0.5);
            transition: 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex; flex-direction: column; gap: 30px;
        }
        .mobile-menu.active { right: 0; }
        .mobile-menu a { font-size: 1.2rem; font-weight: 600; color: var(--text-main); border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 15px; }
        .auth-buttons { display: none; gap: 15px; }

        .btn {
            padding: 12px 24px; border-radius: 50px; font-weight: 600; cursor: pointer;
            transition: all 0.3s; border: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 0.95rem;
        }
        .btn-primary { background: var(--primary); color: white; box-shadow: 0 0 20px var(--primary-glow); width: 100%; } /* Mobil uchun to'liq kenglik */
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text-main); width: 100%; }
        .hero {
            min-height: 100vh; display: flex; align-items: center; padding-top: 80px;
            position: relative; text-align: center; /* Mobil uchun markazlashtirish */
        }
        .hero-grid { display: grid; grid-template-columns: 1fr; gap: 40px; align-items: center; }
        
        .hero-content h1 { font-size: 2.5rem; line-height: 1.1; margin-bottom: 20px; }
        .hero-content p { font-size: 1rem; color: var(--text-muted); margin-bottom: 30px; max-width: 100%; }
        
        .hero-visual { position: relative; height: 300px; width: 100%; display: flex; justify-content: center; align-items: center; }
        #heroCanvas { width: 100%; height: 100%; }
        .stats-section { background: var(--bg-card); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); padding: 40px 0; }
        .stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; text-align: center; }
        .stat-item h3 { font-size: 2rem; color: var(--text-main); margin-bottom: 5px; }
        .stat-item p { color: var(--primary); font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; }

        /* --- FEATURES --- */
        .section-header { text-align: center; margin-bottom: 40px; }
        .section-header h2 { font-size: 2rem; margin: 10px 0; }
        
        .features-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
        .feature-card {
            background: var(--bg-card); border: 1px solid var(--border);
            padding: 25px; border-radius: 15px; transition: 0.4s;
        }
        .feature-icon { width: 50px; height: 50px; background: rgba(99, 102, 241, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: var(--primary); margin-bottom: 15px; }
        .feature-card h3 { font-size: 1.1rem; margin-bottom: 10px; }

        /* --- PROCESS SECTION (Mobile Vertical) --- */
        .steps-container { position: relative; display: flex; flex-direction: column; gap: 40px; }
        .step-line { display: none; } /* Mobilda chiziqni yashiramiz */
        
        .step-row { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 15px; }
        .step-number { width: 40px; height: 40px; background: var(--bg-dark); border: 2px solid var(--primary); color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; z-index: 2; box-shadow: 0 0 15px var(--primary-glow); }
        .step-content { width: 100%; background: var(--bg-card); padding: 20px; border-radius: 15px; border: 1px solid var(--border); }

        /* --- TESTIMONIALS --- */
        .testimonial-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
        .testimonial-card { background: var(--bg-card); padding: 20px; border-radius: 15px; border: 1px solid var(--border); }
        .user-info { display: flex; align-items: center; gap: 15px; margin-top: 20px; }
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; background: #334155; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; }

        /* --- FOOTER --- */
        footer { background: #05080C; padding-top: 60px; border-top: 1px solid var(--border); }
        .footer-grid { display: grid; grid-template-columns: 1fr; gap: 40px; margin-bottom: 40px; }
        .footer-col h4 { font-size: 1.1rem; margin-bottom: 20px; color: white; }
        .social-links { display: flex; gap: 15px; }
        .social-link { width: 40px; height: 40px; background: rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: 0.3s; }

        /* --- ACTIVITY FEED (Mobile Hidden) --- */
        .activity-feed { display: none; } /* Mobil ekranda joy olishi uchun yashiramiz */

        /* --- LOADER --- */
        .loader-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: var(--bg-dark); z-index: 9999; display: flex; flex-direction: column; justify-content: center; align-items: center; opacity: 0; pointer-events: none; transition: 0.5s; }
        .loader-overlay.active { opacity: 1; pointer-events: all; }
        .spinner { width: 50px; height: 50px; border: 4px solid var(--border); border-top: 4px solid var(--primary); border-radius: 50%; animation: spin 1s linear infinite; margin-bottom: 20px; }
        @keyframes spin { 100% { transform: rotate(360deg); } }

        /* Animations */
        .reveal { opacity: 0; transform: translateY(30px); transition: all 0.8s ease; }
        .reveal.active { opacity: 1; transform: translateY(0); }

        /* --- MEDIA QUERIES (Desktop Mode) --- */
        @media(min-width: 768px) {
            .nav-menu { display: flex; }
            .hamburger { display: none; }
            .auth-buttons { display: flex; }
            
            .hero { text-align: left; }
            .hero-content h1 { font-size: 3.5rem; }
            .hero-grid { grid-template-columns: 1.2fr 1fr; }
            .hero-visual { height: 500px; }
            
            .btn { width: auto; }
            
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
            .features-grid { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
            
            /* Process Desktop */
            .steps-container { display: block; }
            .step-line { display: block; position: absolute; left: 50%; top: 0; bottom: 0; width: 2px; background: var(--border); transform: translateX(-50%); }
            .step-row { display: flex; flex-direction: row; justify-content: center; align-items: center; margin-bottom: 60px; position: relative; z-index: 1; width: 100%; }
            .step-row:nth-child(even) { flex-direction: row-reverse; }
            .step-content { width: 45%; }
            
            .testimonial-grid { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
            .footer-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
            
            .activity-feed { display: block; position: fixed; bottom: 20px; right: 20px; width: 300px; z-index: 900; }
            .activity-card { background: rgba(21, 26, 35, 0.9); backdrop-filter: blur(10px); border: 1px solid var(--border); padding: 15px; border-radius: 12px; margin-bottom: 10px; display: flex; align-items: center; gap: 15px; animation: slideIn 0.5s ease-out forwards; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
            @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
            @keyframes fadeOut { to { transform: translateX(100%); opacity: 0; } }
        }
    </style>
</head>
<body>

    <div class="bg-animation">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>
    <div class="loader-overlay" id="loader">
        <div class="spinner"></div>
        <p style="font-size: 1.2rem; font-weight: 600;">Yuklanmoqda...</p>
    </div>
    <header id="header">
        <div class="container nav-content">
            <div class="logo" onclick="window.scrollTo(0,0)">
                <i class="fas fa-atom"></i>
                <span>Mock-Exam<span class="text-gradient">.uz</span></span>
            </div>
            <nav class="nav-menu">
                <a href="#home" onclick="closeMenu()">Bosh sahifa</a>
                <a href="#features" onclick="closeMenu()">Imkoniyatlar</a>
                <a href="#process" onclick="closeMenu()">Jarayon</a>
                <a href="#reviews" onclick="closeMenu()">Sharhlar</a>
                <a href="#contact" onclick="closeMenu()">Aloqa</a>
            </nav>
            <div class="auth-buttons">
                <button onclick="handleRedirect('login/index.php')" class="btn btn-outline">Kirish</button>
                <button onclick="handleRedirect('register/index.php')" class="btn btn-primary">Ro'yxatdan o'tish</button>
            </div>
            <div class="hamburger" onclick="toggleMenu()">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </header>
    <div class="mobile-menu" id="mobileMenu">
        <a href="#home" onclick="toggleMenu()"><i class="fas fa-home"></i> Bosh sahifa</a>
        <a href="#features" onclick="toggleMenu()"><i class="fas fa-star"></i> Imkoniyatlar</a>
        <a href="#process" onclick="toggleMenu()"><i class="fas fa-tasks"></i> Jarayon</a>
        <a href="#reviews" onclick="toggleMenu()"><i class="fas fa-comment"></i> Sharhlar</a>
        <div style="margin-top: 20px; display: flex; flex-direction: column; gap: 15px;">
            <button onclick="handleRedirect('login/index.php'); toggleMenu();" class="btn btn-outline"><i class="fas fa-sign-in-alt"></i> Kirish</button>
            <button onclick="handleRedirect('register/index.php'); toggleMenu();" class="btn btn-primary"><i class="fas fa-user-plus"></i> Ro'yxatdan o'tish</button>
        </div>
    </div>

    <main>
        <section id="home" class="hero">
            <div class="container hero-grid">
                <div class="hero-content reveal">
                    <div style="display: inline-block; padding: 5px 15px; background: rgba(99, 102, 241, 0.1); border-radius: 20px; color: var(--primary); font-size: 0.8rem; font-weight: 600; margin-bottom: 15px;">
                     O'zbekistonning №1 Platformasi
                    </div>
                    <h1>Imtihondagi <br> <span class="text-gradient">Qo'rquvni Mag'lub Et !!!</span></h1>
                    <p>Haqiqiy imtihon sharoitida sinang. O'z natijangizni oldindan bilib, ishonch bilan g'alaba qozoning.</p>
                    <div style="display: flex; gap: 15px; flex-direction: column;">
                        <button onclick="handleRedirect('register/index.php')" class="btn btn-primary" style="padding: 15px;">Boshlash <i class="fas fa-arrow-right"></i></button>
                        <button class="btn btn-outline"><i class="fas fa-play-circle"></i> Video ko'rish</button>
                    </div>
                </div>

                <div class="hero-visual reveal">
                    <canvas id="heroCanvas"></canvas>
                </div>
            </div>
        </section>

        <section class="stats-section">
            <div class="container stats-grid">
                <div class="stat-item reveal"><h3 data-target="3122+">0</h3><p>Foydalanuvchilar</p></div>
                <div class="stat-item reveal"><h3 data-target="124+">0</h3><p>Test Savollari</p></div>
                <div class="stat-item reveal"><h3 data-target="86+">0</h3><p>% O'tish</p></div>
                <div class="stat-item reveal"><h3 data-target="128+">0</h3><p>O'qituvchilar</p></div>
            </div>
        </section>

        <section id="features" class="section-padding">
            <div class="container">
                <div class="section-header reveal">
                    <h2>Nega Aynan Biz?</h2>
                </div>
                <div class="features-grid">
                    <div class="feature-card reveal">
                        <div class="feature-icon"><i class="fas fa-brain"></i></div>
                        <h3>AI Tahlil</h3>
                        <p>Xatolaringizni aniqlaydigan aqlli tizim.</p>
                    </div>
                    <div class="feature-card reveal">
                        <div class="feature-icon"><i class="fas fa-certificate"></i></div>
                        <h3>Sertifikat</h3>
                        <p>Natijalaringiz bo‘yicha elektron hujjat.</p>
                    </div>
                    <div class="feature-card reveal">
                        <div class="feature-icon"><i class="fas fa-mobile-alt"></i></div>
                        <h3>Har yerdan</h3>
                        <p>Telefon, planshet yoki kompyuterdan kirish.</p>
                    </div>
                    <div class="feature-card reveal">
                        <div class="feature-icon"><i class="fas fa-user-shield"></i></div>
                        <h3>Xavfsiz</h3>
                        <p>Ma'lumotlaringiz maxfiy saqlanadi.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="process" class="section-padding" style="background: #0d1118;">
            <div class="container">
                <div class="section-header reveal">
                    <h2>Qanday Ishlaydi?</h2>
                </div>
                <div class="steps-container">
                    <div class="step-line"></div>
                    <div class="step-row reveal">
                        <div class="step-number">1</div>
                        <div class="step-content"><h3>Ro'yxatdan O'ting</h3><p>Tizimga oddiy kirish.</p></div>
                    </div>
                    <div class="step-row reveal">
                        <div class="step-number">2</div>
                        <div class="step-content"><h3>Testni Tanlang</h3><p>Qiziqtirgan fanni tanlang.</p></div>
                    </div>
                    <div class="step-row reveal">
                        <div class="step-number">3</div>
                        <div class="step-content"><h3>Imtihondan O'ting</h3><p>Haqiqiy sharoitda sinang.</p></div>
                    </div>
                </div>
            </div>
        </section>

        <section id="reviews" class="section-padding">
            <div class="container">
                <div class="section-header reveal"><h2>Sharhlar</h2></div>
                <div class="testimonial-grid">
                    <div class="testimonial-card reveal">
                        <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                        <p style="color: var(--text-muted); font-size: 0.9rem;">"DTImda 190 ball to‘pladim. Testlar juda real."</p>
                        <div class="user-info"><div class="user-avatar">AS</div><div><h4>Azizbek</h4><span style="font-size: 0.7rem; color: var(--text-muted);">Abituriyent</span></div></div>
                    </div>
                    <div class="testimonial-card reveal">
                        <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                        <p style="color: var(--text-muted); font-size: 0.9rem;">"O'qituvchi sifatiga juda qulay."</p>
                        <div class="user-info"><div class="user-avatar">NR</div><div><h4>Nodira</h4><span style="font-size: 0.7rem; color: var(--text-muted);">O'qituvchi</span></div></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section-padding" style="text-align: center; background: linear-gradient(rgba(11,14,20,0.9), rgba(11,14,20,0.9)), url('https://picsum.photos/seed/tech/1280/600'); background-size: cover; background-attachment: fixed;">
            <div class="container reveal">
                <h2 style="font-size: 1.8rem; margin-bottom: 20px;">Kutilmagan Natijaga Erishmoqchimisiz?</h2>
                <button onclick="handleRedirect('register/index.php')" class="btn btn-primary">Hoziroq Boshlash</button>
            </div>
        </section>
    </main>

    <footer id="contact">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <div class="logo" style="margin-bottom: 15px; font-size: 1.2rem;">Mock-Exam<span>.uz</span></div>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">O‘zbekistonda ta’lim sifatini oshirish uchun yaratilgan ekotizim.</p>
                </div>
                <div class="footer-col">
                    <h4>Tezkor</h4>
                    <ul style="color: var(--text-muted); font-size: 0.9rem;">
                        <li><a href="#home">Bosh Sahifa</a></li>
                        <li><a href="#features">Imkoniyatlar</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Bog'lanish</h4>
                    <ul style="color: var(--text-muted); font-size: 0.9rem;">
                        <li>+998 50 737 1616</li>
                        <li>info@mock-exam.uz</li>
                    </ul>
                </div>
            </div>
            <div style="text-align: center; padding-top: 20px; color: var(--text-muted); font-size: 0.8rem;">&copy; 2023 Mock-exam.uz</div>
        </div>
    </footer>

    <!-- Activity Feed (Desktop only via CSS) -->
    <div class="activity-feed" id="activityFeed"></div>

    <script>
        // --- 1. MOBILE MENU TOGGLE ---
        function toggleMenu() {
            const menu = document.getElementById('mobileMenu');
            const hamburger = document.querySelector('.hamburger i');
            menu.classList.toggle('active');
            
            // Icon o'zgarishi
            if (menu.classList.contains('active')) {
                hamburger.classList.remove('fa-bars');
                hamburger.classList.add('fa-times');
            } else {
                hamburger.classList.remove('fa-times');
                hamburger.classList.add('fa-bars');
            }
        }
        function closeMenu() {
            document.getElementById('mobileMenu').classList.remove('active');
            document.querySelector('.hamburger i').classList.remove('fa-times');
            document.querySelector('.hamburger i').classList.add('fa-bars');
        }

        // --- 2. SCROLL ANIMATIONS ---
        const observerOptions = { threshold: 0.1 };
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                    if(entry.target.classList.contains('stat-item')) {
                        const h3 = entry.target.querySelector('h3');
                        if(h3) animateValue(h3, 0, parseInt(h3.getAttribute('data-target')), 2000);
                    }
                }
            });
        }, observerOptions);
        document.querySelectorAll('.reveal, .stat-item').forEach(el => observer.observe(el));

        function animateValue(obj, start, end, duration) {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                obj.innerHTML = Math.floor(progress * (end - start) + start).toLocaleString();
                if (progress < 1) window.requestAnimationFrame(step);
            };
            window.requestAnimationFrame(step);
        }

        function handleRedirect(url) {
            const loader = document.getElementById('loader');
            loader.classList.add('active');
            setTimeout(() => {
                loader.innerHTML = `
                    <i class="fas fa-check-circle" style="font-size: 3rem; color: #10b981; margin-bottom: 20px;"></i>
                    <p>${url} ga yo‘naltirilmoqda...</p>
                    <button onclick="location.reload()" style="margin-top: 20px; padding: 10px 20px; background: #334155; border: none; color: white; border-radius: 5px; cursor: pointer;">Orqaga</button>
                `;
            }, 1000);
        }

        const canvas = document.getElementById('heroCanvas');
        const ctx = canvas.getContext('2d');
        let width, height;

        function resizeCanvas() {
            const parent = canvas.parentElement;
            width = canvas.width = parent.clientWidth;
            height = canvas.height = parent.clientHeight;
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        class Particle {
            constructor() {
                this.x = Math.random() * width;
                this.y = Math.random() * height;
                this.vx = (Math.random() - 0.5) * 0.5;
                this.vy = (Math.random() - 0.5) * 0.5;
                this.size = Math.random() * 2 + 1;
                this.color = Math.random() > 0.5 ? '#6366F1' : '#ec4899';
            }
            update() {
                this.x += this.vx;
                this.y += this.vy;
                if (this.x < 0 || this.x > width) this.vx *= -1;
                if (this.y < 0 || this.y > height) this.vy *= -1;
            }
            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fillStyle = this.color;
                ctx.globalAlpha = 0.6;
                ctx.fill();
                ctx.globalAlpha = 1;
            }
        }
        const particles = Array.from({ length: 40 }, () => new Particle()); // Mobil uchun miqdorni kamaytirdim
        function animate() {
            ctx.clearRect(0, 0, width, height);
            particles.forEach((p, i) => {
                p.update();
                p.draw();
                for (let j = i + 1; j < particles.length; j++) {
                    const p2 = particles[j];
                    const dx = p.x - p2.x;
                    const dy = p.y - p2.y;
                    const dist = Math.sqrt(dx*dx + dy*dy);
                    if (dist < 100) {
                        ctx.beginPath();
                        ctx.strokeStyle = `rgba(255, 255, 255, ${0.1 - dist/1000})`;
                        ctx.lineWidth = 0.5;
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(p2.x, p2.y);
                        ctx.stroke();
                    }
                }
            });
            requestAnimationFrame(animate);
        }
        animate();

        const names = [
  "Aziz", "Malika", "Jasur", "Nilufar", "Doniyor", "Saida", "Bobur", "Madina", "Abbos", "Lola",
  "Sardor", "Gulnoza", "Sherzod", "Zarina", "Doston", "Kamola", "Ulug‘bek", "Oysara", "Javohir", "Sevara",
  "Dilshod", "Feruza", "Shahzod", "Rano", "Muhammadali", "Aziza", "Umid", "Nodira", "Bekzod", "Go‘zal",
  "Asilbek", "Rayhona", "Oybek", "Shahlo", "Shohruh", "Mohira", "Islom", "Muslima", "Otabek", "Dilnoza",
  "Jahongir", "Maftuna", "Behruz", "Shahzoda", "Ulug‘oy", "Sarvinoz", "Alisher", "Gulbahor", "Timur", "Malohat",
  "Elyor", "Dilafruz", "Javlon", "Shahina", "Elbek", "Nafisa", "Rustam", "Sitora", "Sohib", "Nigora",
  "Samandar", "Adiba", "Sanjar", "Gulchehra", "Tohir", "Dilorom", "Farrux", "Robiya", "Kamron", "Nasiba",
  "Amir", "Laylo", "Hamid", "Zilola", "Sherali", "Munisa", "Baxtiyor", "Malohat", "Iroda", "Habibulloh",
  "Suxrob", "Gulrux", "Anvar", "Zuhra", "Jasmina", "Azamat", "Madina", "Iskandar", "Dilbar", "Mushtariy"
];
        const exams = ["Matematika", "Fizika", "Kimyo", "Ingliz tili", "Ona tili"];
        const results = ["A+", "A", "B+", "95%"];

        function addActivity() {
            const feed = document.getElementById('activityFeed');
            if(window.innerWidth < 768) return; // Mobilda ishlamaydi

            const name = names[Math.floor(Math.random() * names.length)];
            const exam = exams[Math.floor(Math.random() * exams.length)];
            const result = results[Math.floor(Math.random() * results.length)];
            
            const card = document.createElement('div');
            card.className = 'activity-card';
            card.innerHTML = `<div style="background: #10b981; width: 8px; height: 8px; border-radius: 50%;"></div><div style="font-size: 0.85rem;"><b>${name}</b> ${exam} dan <b>${result}</b> oldi.</div>`;
            feed.appendChild(card);
            setTimeout(() => {
                card.style.animation = 'fadeOut 0.5s ease-out forwards';
                setTimeout(() => card.remove(), 500);
            }, 4000);
        }
        setInterval(() => {
            if (document.hidden) return;
            addActivity();
        }, 3500);
    </script>
</body>
</html>