{{--
    Standalone error layout. Deliberately touches NO session, DB, auth or
    external CSS: a 500 may be caused by Supabase being down, and with
    SESSION_DRIVER=database anything session-related (csrf_token(),
    layouts/head, lang-sync.js) would throw again while rendering.
    Language: same localStorage 'lang' key + data-en/data-id convention as
    public/js/lang.js, applied by the small inline script at the bottom.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#1A4731">
    <title>@yield('code') — Desa Punggul</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --forest: #1A4731;
            --forest-mid: #2D6A4F;
            --forest-deep: #0F2D1F;
            --gold: #C8961E;
            --gold-light: #F4C842;
            --gold-pale: #FEF3C7;
            --cream: #FDF6EE;
            --cream-border: #EADFCF;
            --text-primary: #1F2937;
            --text-muted: #6B7280;
            --font-body: 'Nunito', system-ui, -apple-system, sans-serif;
            --font-display: 'Playfair Display', Georgia, serif;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center;
            background: var(--cream); color: var(--text-primary); font-family: var(--font-body);
            padding: 72px 16px 0; position: relative; overflow-x: hidden;
        }

        /* Language toggle */
        .lang-toggle { position: absolute; top: 18px; right: 18px; display: flex; gap: 2px; background: #fff; border: 1px solid var(--cream-border); border-radius: 999px; padding: 3px; z-index: 2; }
        .lang-btn { border: 0; background: transparent; font: 700 12px var(--font-body); color: var(--text-muted); padding: 5px 12px; border-radius: 999px; cursor: pointer; }
        .lang-btn.active { background: var(--forest); color: #fff; }

        /* Card */
        .error-card {
            position: relative; z-index: 1; width: 100%; max-width: 480px; text-align: center;
            background: #fff; border: 1px solid var(--cream-border); border-top: 4px solid var(--gold);
            border-radius: 20px; padding: 40px 32px 32px; box-shadow: 0 12px 40px rgba(26,71,49,0.10);
            animation: rise 0.45s ease both;
        }
        .brand { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 800; color: var(--forest); text-decoration: none; letter-spacing: 0.3px; margin-bottom: 24px; }
        .brand-dot { width: 26px; height: 26px; border-radius: 50%; background: var(--forest); border: 2px solid var(--gold); display: inline-flex; align-items: center; justify-content: center; }
        .brand-dot svg { width: 13px; height: 13px; stroke: #fff; fill: none; stroke-width: 2; }

        .error-icon {
            width: 76px; height: 76px; margin: 0 auto 14px; border-radius: 50%;
            background: var(--gold-pale); border: 2px solid var(--gold);
            display: flex; align-items: center; justify-content: center; font-size: 36px; line-height: 1;
        }
        .error-code { font-family: var(--font-display); font-size: 84px; font-weight: 800; line-height: 1; color: var(--forest); letter-spacing: 2px; margin-bottom: 10px; }
        .error-title { font-size: 22px; font-weight: 800; color: var(--text-primary); margin-bottom: 10px; }
        .error-desc { font-size: 15px; line-height: 1.6; color: var(--text-muted); max-width: 360px; margin: 0 auto 26px; }

        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; min-height: 46px; padding: 0 22px;
            border-radius: 12px; font: 700 14.5px var(--font-body); text-decoration: none; cursor: pointer;
            transition: transform 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-primary { background: var(--forest); color: #fff; border: 1.5px solid var(--forest); }
        .btn-primary:hover { background: var(--forest-deep); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,71,49,0.25); }
        .btn-secondary { background: #fff; color: var(--forest); border: 1.5px solid var(--forest); }
        .btn-secondary:hover { background: var(--cream); transform: translateY(-1px); }
        .btn:focus-visible, .lang-btn:focus-visible { outline: 3px solid var(--gold-light); outline-offset: 2px; }

        .error-note { margin-top: 22px; padding-top: 18px; border-top: 1px dashed var(--cream-border); font-size: 13px; line-height: 1.5; color: var(--text-muted); }
        .footer-text { position: relative; z-index: 1; margin: 22px 0 28px; font-size: 12.5px; font-weight: 600; color: var(--forest); opacity: 0.75; text-align: center; }

        /* Village illustration — mountain + rice terraces, pure SVG */
        .landscape { position: fixed; left: 0; right: 0; bottom: 0; width: 100%; height: 38vh; min-height: 200px; z-index: 0; pointer-events: none; }

        @keyframes rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) { .error-card { animation: none; } .btn:hover { transform: none; } }

        @media (max-width: 480px) {
            body { padding-top: 64px; }
            .error-card { padding: 32px 20px 24px; border-radius: 16px; }
            .error-code { font-size: 64px; }
            .error-title { font-size: 19px; }
            .error-desc { font-size: 14px; }
            .actions { flex-direction: column; }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="lang-toggle" role="group" aria-label="Language">
        <button type="button" class="lang-btn" data-lang-toggle="en">EN</button>
        <button type="button" class="lang-btn" data-lang-toggle="id">ID</button>
    </div>

    <svg class="landscape" viewBox="0 0 1440 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
        <circle cx="1120" cy="120" r="46" fill="#F4C842" opacity="0.35"/>
        <path d="M0 300 L260 150 L420 230 L700 70 L960 220 L1120 150 L1440 290 L1440 400 L0 400 Z" fill="#1A4731" opacity="0.10"/>
        <path d="M640 118 L700 70 L760 112 L730 104 L700 120 L672 106 Z" fill="#FDF6EE" opacity="0.7"/>
        <path d="M0 320 C240 280 480 300 720 286 C960 272 1200 292 1440 280 L1440 400 L0 400 Z" fill="#2D6A4F" opacity="0.16"/>
        <path d="M0 348 C260 320 520 338 760 326 C1000 314 1240 332 1440 322 L1440 400 L0 400 Z" fill="#1A4731" opacity="0.18"/>
        <path d="M0 376 C280 356 560 370 820 360 C1080 350 1280 364 1440 358 L1440 400 L0 400 Z" fill="#1A4731" opacity="0.26"/>
        <g stroke="#C8961E" stroke-width="2" fill="none" opacity="0.35">
            <path d="M0 334 C260 306 520 324 760 312 C1000 300 1240 318 1440 308"/>
            <path d="M0 362 C280 340 560 354 820 344 C1080 334 1280 348 1440 342"/>
        </g>
    </svg>

    <main class="error-card">
        <a href="{{ url('/') }}" class="brand">
            <span class="brand-dot"><svg viewBox="0 0 24 24"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg></span>
            Desa Punggul
        </a>

        <div class="error-icon" aria-hidden="true">@yield('icon')</div>
        <div class="error-code">@yield('code')</div>
        <h1 class="error-title">@yield('title')</h1>
        <p class="error-desc">@yield('description')</p>

        <div class="actions">@yield('actions')</div>

        @hasSection('note')
            <p class="error-note">@yield('note')</p>
        @endif
    </main>

    <p class="footer-text" data-en="Desa Punggul Digital Village Helpdesk" data-id="Helpdesk Desa Digital Punggul">Helpdesk Desa Digital Punggul</p>

    <script>
        (function () {
            var KEY = 'lang';
            function get() { try { return localStorage.getItem(KEY) || 'id'; } catch (e) { return 'id'; } }
            function apply(lang) {
                document.querySelectorAll('[data-en], [data-id]').forEach(function (el) {
                    var t = el.getAttribute('data-' + lang);
                    if (t) el.textContent = t;
                });
                document.querySelectorAll('[data-lang-toggle]').forEach(function (b) {
                    b.classList.toggle('active', b.getAttribute('data-lang-toggle') === lang);
                    b.setAttribute('aria-pressed', b.getAttribute('data-lang-toggle') === lang);
                });
                document.documentElement.lang = lang;
            }
            document.querySelectorAll('[data-lang-toggle]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var lang = b.getAttribute('data-lang-toggle');
                    try { localStorage.setItem(KEY, lang); } catch (e) {}
                    apply(lang);
                });
            });
            // history.back() does nothing when the error page was opened directly
            document.querySelectorAll('[data-back]').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    if (history.length > 1) { e.preventDefault(); history.back(); }
                });
            });
            apply(get());
        })();
    </script>
</body>
</html>
