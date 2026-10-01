<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>Desa Punggul — Village Helpdesk</title>
    <style>
        html { scroll-behavior: smooth; }
        a { color: inherit; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 24px; }

        /* ── Navbar ── */
        .main-nav {
            position: sticky; top: 0; z-index: 100;
            background: var(--forest);
            height: 60px;
            display: flex;
            align-items: center;
            transition: background-color 0.3s ease, backdrop-filter 0.3s ease;
        }
        .main-nav.scrolled {
            background: rgba(26,71,49,0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: var(--shadow-md);
        }
        .main-nav .wrap { display: flex; align-items: center; justify-content: space-between; gap: 16px; width: 100%; }
        .nav-brand { display: flex; align-items: center; gap: 10px; font-size: 17px; font-weight: 700; color: #fff; text-decoration: none; font-family: var(--font-display); }
        .nav-brand-mark { flex-shrink: 0; cursor: pointer; }
        .nav-brand-mark svg { display: block; }
        .nav-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .nav-btn {
            font-size: 13px; font-weight: 700; padding: 8px 16px; border-radius: var(--radius-md);
            text-decoration: none; transition: var(--transition-fast); border: 1.5px solid transparent;
        }
        .nav-btn-secondary { color: #fff; border-color: rgba(255,255,255,0.35); }
        .nav-btn-secondary:hover { background: rgba(255,255,255,0.1); }
        .nav-btn-primary { background: #fff; color: var(--forest); }
        .nav-btn-primary:hover { background: var(--cream); }

        /* ── Hero ── */
        .hero {
            position: relative;
            background: var(--cream);
            background-image: radial-gradient(circle at 15% 85%, rgba(200,150,30,0.07) 0%, transparent 50%),
                              radial-gradient(circle at 85% 15%, rgba(44,106,79,0.07) 0%, transparent 50%);
            padding: 48px 0 56px;
            overflow: hidden;
        }
        .hero::after {
            content: '';
            position: absolute;
            left: 0; right: 0; bottom: 0;
            height: 90px;
            background: linear-gradient(to bottom, transparent, var(--cream));
            pointer-events: none;
        }
        .hero .wrap { display: flex; align-items: center; gap: 48px; position: relative; z-index: 1; }
        .hero-copy { flex: 1; min-width: 0; }
        .hero-copy h1 {
            font-family: var(--font-display); font-weight: 700;
            font-size: clamp(36px, 5vw, 56px); line-height: 1.12;
            color: var(--text-primary); margin-bottom: 18px;
        }
        .hero-copy p { font-size: 16px; color: var(--text-secondary); line-height: 1.65; max-width: 460px; margin-bottom: 30px; }
        .hero-ctas { display: flex; gap: 14px; flex-wrap: wrap; }
        .cta-btn {
            display: inline-flex; align-items: center; gap: 8px;
            font-family: var(--font-body); font-size: 15px; font-weight: 700;
            padding: 14px 26px; border-radius: var(--radius-lg); text-decoration: none;
            transition: var(--transition-fast);
        }
        .cta-btn:active { transform: scale(0.98); }
        .cta-primary { background: var(--forest); color: #fff; border: 1.5px solid var(--forest); }
        .cta-primary:hover { background: var(--forest-deep); }
        .cta-secondary { background: transparent; color: var(--forest); border: 1.5px solid var(--forest); }
        .cta-secondary:hover { background: rgba(26,71,49,0.06); }
        .hero-art { flex-shrink: 0; width: 320px; max-width: 40vw; }
        .hero-art svg { width: 100%; height: auto; animation: float 4s ease-in-out infinite; }

        @media (max-width: 760px) {
            .hero .wrap { flex-direction: column; }
            .hero-art { width: 220px; max-width: 60vw; order: -1; }
            .hero-copy p { max-width: none; }
        }

        /* ── How it works ── */
        .section { padding: 64px 0; }
        .section-title { text-align: center; font-family: var(--font-display); font-size: 28px; font-weight: 700; color: var(--text-primary); margin-bottom: 40px; }

        .feature-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; }
        @media (max-width: 760px) { .feature-grid { grid-template-columns: 1fr; } }

        .how-card {
            background: var(--cream-card); border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            padding: 28px 24px; text-align: center;
            transition: var(--transition-base);
            opacity: 0;
        }
        .how-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-xl); }
        .how-icon-wrap {
            width: 64px; height: 64px; border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .how-icon-ask {
            background: linear-gradient(135deg, #E8F5EE 0%, #D1EAD9 100%);
            box-shadow: 0 4px 12px rgba(26,71,49,0.12);
        }
        .how-icon-report {
            background: linear-gradient(135deg, #FEF3C7 0%, #FDE68A 100%);
            box-shadow: 0 4px 12px rgba(200,150,30,0.15);
        }
        .how-icon-track {
            background: linear-gradient(135deg, #E0F2FE 0%, #BAE6FD 100%);
            box-shadow: 0 4px 12px rgba(37,99,235,0.12);
        }
        .how-emoji { font-size: 28px; line-height: 1; display: block; }
        .how-card:hover .how-icon-wrap { transform: translateY(-4px) scale(1.05); }
        .how-card h3 { font-size: 16.5px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px; }
        .how-card p { font-size: 13.5px; color: var(--text-muted); line-height: 1.6; }

        /* ── Stats bar ── */
        .stats-bar { background: var(--forest-deep); padding: 44px 0; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; text-align: center; }
        @media (max-width: 760px) { .stats-grid { grid-template-columns: 1fr; gap: 28px; } }
        .stat-value { font-family: var(--font-display); font-size: 40px; font-weight: 700; color: var(--gold-light); margin-bottom: 6px; }
        .stat-label { font-size: 13px; color: rgba(255,255,255,0.7); font-weight: 500; font-family: var(--font-body); }

        /* ── Footer ── */
        .footer { background: var(--forest-deep); border-top: 2px solid var(--gold); padding: 36px 0; }
        .footer .wrap { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
        .footer-brand { font-size: 14px; font-weight: 700; color: #fff; }
        .footer-brand span { display: block; font-size: 12px; font-weight: 500; color: rgba(255,255,255,0.55); margin-top: 2px; }
        .footer-meta { text-align: right; font-size: 12.5px; color: rgba(255,255,255,0.6); line-height: 1.7; }
        @media (max-width: 600px) { .footer .wrap { flex-direction: column; text-align: center; } .footer-meta { text-align: center; } }
    </style>
</head>
<body>

<nav class="main-nav batik-pattern">
    <div class="wrap">
        <a href="{{ route('home') }}" class="nav-brand">
            @include('partials.brand', ['size' => 'sm'])
            <span>Desa Punggul</span>
        </a>
        <div class="nav-right">
            @include('partials.lang-toggle')
            @auth
                <a href="{{ route('chat.index') }}" class="nav-btn nav-btn-primary" data-en="Go to Chat" data-id="Ke Perbualan">Go to Chat</a>
            @else
                <a href="{{ route('login') }}" class="nav-btn nav-btn-secondary" data-en="Login" data-id="Masuk">Login</a>
                <a href="{{ route('register') }}" class="nav-btn nav-btn-primary" data-en="Register" data-id="Daftar">Register</a>
            @endauth
        </div>
    </div>
</nav>

<section class="hero">
    <div class="wrap">
        <div class="hero-copy stagger">
            <h1 data-en="Your Village, Better Connected" data-id="Desa Anda, Lebih Terhubung">Your Village, Better Connected</h1>
            <p data-en="Ask questions, report issues, and track resolutions — all in one place."
               data-id="Tanyakan pertanyaan, laporkan masalah, dan pantau penyelesaian — semua dalam satu tempat.">
                Ask questions, report issues, and track resolutions — all in one place.
            </p>
            <div class="hero-ctas">
                <a href="{{ route('chat.index') }}" class="cta-btn cta-primary" data-en="Ask a Question" data-id="Tanya Sekarang">Ask a Question</a>
                <a href="{{ route('login') }}" class="cta-btn cta-secondary" data-en="Track My Report" data-id="Lacak Laporan Saya">Track My Report</a>
            </div>
        </div>
        <div class="hero-art">
            <svg viewBox="0 0 240 220" xmlns="http://www.w3.org/2000/svg">
                <!-- ground -->
                <rect x="20" y="168" width="200" height="6" rx="3" fill="#E2CBA8"/>
                <!-- house body -->
                <rect x="78" y="110" width="84" height="60" rx="4" fill="#FFFAF5" stroke="#1A4731" stroke-width="3"/>
                <!-- roof -->
                <path d="M64 114 L120 68 L176 114 Z" fill="#1A4731"/>
                <!-- door -->
                <rect x="108" y="138" width="24" height="32" rx="2" fill="#2D6A4F"/>
                <!-- window -->
                <rect x="86" y="122" width="18" height="18" rx="2" fill="#C8961E"/>
                <rect x="136" y="122" width="18" height="18" rx="2" fill="#C8961E"/>
                <!-- roof accent flag -->
                <line x1="120" y1="68" x2="120" y2="50" stroke="#1A4731" stroke-width="3" stroke-linecap="round"/>
                <circle cx="120" cy="46" r="6" fill="#C8961E"/>
                <!-- small trees -->
                <circle cx="42" cy="150" r="16" fill="#52B788"/>
                <rect x="39" y="160" width="6" height="12" fill="#1A4731"/>
                <circle cx="200" cy="150" r="16" fill="#52B788"/>
                <rect x="197" y="160" width="6" height="12" fill="#1A4731"/>
            </svg>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <h2 class="section-title" data-en="How It Works" data-id="Cara Kerja">How It Works</h2>
        <div class="feature-grid">
            <div class="how-card">
                <div class="how-icon-wrap how-icon-ask">
                    <span class="how-emoji">💬</span>
                </div>
                <h3 data-en="Ask Anything" data-id="Tanya Apa Saja">Ask Anything</h3>
                <p data-en="Type your question and get an instant answer from our knowledge base."
                   data-id="Ketik pertanyaan Anda dan dapatkan jawaban instan.">
                    Type your question and get an instant answer from our knowledge base.
                </p>
            </div>
            <div class="how-card">
                <div class="how-icon-wrap how-icon-report">
                    <span class="how-emoji">📝</span>
                </div>
                <h3 data-en="Report an Issue" data-id="Laporkan Masalah">Report an Issue</h3>
                <p data-en="If we can't answer, submit a ticket. We track every report until it's resolved."
                   data-id="Jika kami tidak dapat menjawab, ajukan tiket.">
                    If we can't answer, submit a ticket. We track every report until it's resolved.
                </p>
            </div>
            <div class="how-card">
                <div class="how-icon-wrap how-icon-track">
                    <span class="how-emoji">🔔</span>
                </div>
                <h3 data-en="Stay Updated" data-id="Tetap Terupdate">Stay Updated</h3>
                <p data-en="Track your report status and get notified when it's resolved."
                   data-id="Pantau status laporan Anda.">
                    Track your report status and get notified when it's resolved.
                </p>
            </div>
        </div>
    </div>
</section>

<section class="stats-bar batik-pattern">
    <div class="wrap">
        <div class="stats-grid">
            <div>
                <div class="stat-value"><span data-count="24" data-suffix="/7">0</span></div>
                <div class="stat-label" data-en="Always Online" data-id="Selalu Online">Always Online</div>
            </div>
            <div>
                <div class="stat-value">&lt; <span data-count="3" data-suffix=" Days">0</span></div>
                <div class="stat-label" data-en="Average Resolution" data-id="Rata-rata Penyelesaian">Average Resolution</div>
            </div>
            <div>
                <div class="stat-value"><span data-count="100" data-suffix="%">0</span></div>
                <div class="stat-label" data-en="Every Report Logged" data-id="Setiap Laporan Dicatat">Every Report Logged</div>
            </div>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="wrap">
        <div class="footer-brand">
            Desa Punggul
            <span>Village Helpdesk System</span>
        </div>
        <div class="footer-meta">
            © 2026 Desa Punggul<br>
            036117993304 · ppidpungguljaya@gmail.com
        </div>
    </div>
</footer>

<script>
    // Language toggling is handled by js/lang.js (shared across villager
    // pages) — it applies data-en/data-id automatically on load and wires
    // up any [data-lang-toggle] buttons, so no page-local script is needed.

    // Navbar scroll effect
    window.addEventListener('scroll', () => {
        const nav = document.querySelector('.main-nav');
        if (window.scrollY > 20) {
            nav.classList.add('scrolled');
        } else {
            nav.classList.remove('scrolled');
        }
    });

    // Intersection Observer for stats counter
    const statsObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounters();
                statsObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    const statsBar = document.querySelector('.stats-bar');
    if (statsBar) statsObserver.observe(statsBar);

    function animateCounters() {
        const counters = document.querySelectorAll('[data-count]');
        counters.forEach(counter => {
            const target = parseInt(counter.dataset.count);
            const duration = 1500;
            const step = target / (duration / 16);
            let current = 0;
            const timer = setInterval(() => {
                current += step;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                counter.textContent = Math.floor(current) +
                    (counter.dataset.suffix || '');
            }, 16);
        });
    }

    // Scroll reveal for How It Works cards
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                entry.target.style.animationDelay = (i * 0.1) + 's';
                entry.target.classList.add('animate-fade-up');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.2 });

    document.querySelectorAll('.how-card').forEach(card => revealObserver.observe(card));
</script>
</body>
</html>
