// Landing page demo bootstrap. Stays tiny: GSAP and Three.js load after the page
// has loaded (the hero text never waits for them), Three.js only if the device can use it.
// Also starts the GSAP section reveals below the demo (reveal.js).
const stage = document.getElementById('bd-demo-stage');

const lerp = (a, b, t) => a + (b - a) * t;
// Screen size in CSS px; m: 0 = laptop, 1 = phone
const size = (m) => [Math.round(lerp(1024, 360, m)), Math.round(lerp(640, 740, m))];

function canUse3D() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return false;
    if (navigator.connection?.saveData) return false;
    if (navigator.deviceMemory && navigator.deviceMemory <= 2) return false;
    if (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2) return false;
    try {
        return !!document.createElement('canvas').getContext('webgl2');
    } catch {
        return false;
    }
}

async function start() {
    const { gsap } = await import('gsap');
    const { buildTimeline, CHAPTERS, DURATION, PLAYBACK_SPEED } = await import('./timeline.js');

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const narrow = window.matchMedia('(max-width: 699px)');
    const screen = stage.querySelector('[data-device]');
    const use3D = canUse3D();

    await document.fonts?.ready;

    // Everything the timeline and the 3D stage share
    const state = { m: narrow.matches ? 1 : 0, sparkle: 0, stars: 0 };

    const { tl, sync } = buildTimeline(stage, state);
    tl.timeScale(PLAYBACK_SPEED);
    tl.time(0.6); // past the loop's fade-in: the first run starts on a visible screen

    // ── Flat version (no WebGL, reduced motion, slow device): the screen in a
    // CSS frame, scaled to fit. Same story, chapters and switch.
    let flat = false;
    function layoutFlat() {
        const { clientWidth: w, clientHeight: h } = stage;
        const [sw, sh] = size(state.m);
        const s = Math.min((w * 0.9) / sw, (h * 0.92) / sh);
        screen.style.transformOrigin = '0 0';
        screen.style.transform = `translate(${(w - sw * s) / 2}px, ${(h - sh * s) / 2}px) scale(${s})`;
        screen.style.borderRadius = `${lerp(12, 36, state.m)}px`;
        screen.style.boxShadow = '0 0 0 8px #0b0c0c, 0 30px 70px rgba(15,42,29,.3)';
    }

    function applySize() {
        const [w, h] = size(state.m);
        screen.style.width = `${w}px`;
        screen.style.height = `${h}px`;
        if (flat) layoutFlat();
        sync(); // scroll limits and the tap marker depend on the layout
    }

    let view = null;
    function goFlat() {
        view?.dispose();
        view = null;
        flat = true;
        stage.dataset.mode = 'flat';
        applySize();
        new ResizeObserver(layoutFlat).observe(stage);
    }

    applySize();
    if (use3D) {
        try {
            const { createStage } = await import('./stage3d.js');
            view = createStage(stage, screen, state, { size, onTooSlow: window.__bdDemoNoWatchdog ? null : goFlat });
            stage.dataset.mode = '3d';
        } catch {
            goFlat(); // WebGL context or chunk failure: the flat version still works
        }
    } else {
        goFlat();
    }
    stage.classList.remove('opacity-0');

    // ── Laptop / phone ──
    // Small screens always show the phone. Elsewhere: the laptop, until the
    // visitor picks. The story keeps playing while the device reshapes.
    const viewBtns = [...document.querySelectorAll('[data-demo-view]')];
    let chosen = 'laptop';
    function setView(animate) {
        const phone = narrow.matches || chosen === 'phone';
        viewBtns.forEach((b) => b.setAttribute('aria-pressed', String((b.dataset.demoView === 'phone') === phone)));
        gsap.killTweensOf(state, 'm');
        gsap.to(state, {
            m: phone ? 1 : 0,
            duration: animate && !reducedMotion ? 1 : 0,
            ease: 'power3.inOut',
            onUpdate: applySize,
        });
    }
    viewBtns.forEach((b) => b.addEventListener('click', () => {
        chosen = b.dataset.demoView;
        setView(true);
    }));
    narrow.addEventListener('change', () => setView(false));
    setView(false);

    // ── Controls ──
    const controls = document.getElementById('bd-demo-controls');
    const pauseBtn = controls.querySelector('[data-demo-pause]');
    const chapterBtns = [...controls.querySelectorAll('[data-chapter]')];
    const fills = chapterBtns.map((b) => b.querySelector('[data-chapter-fill]'));
    const captions = [...document.querySelectorAll('[data-chapter-caption]')];

    let userPaused = false;
    let visibleRatio = 0;
    let started = false; // waits until most of the device is on screen
    let wasVisible = false;

    function apply() {
        const visible = visibleRatio > 0 && !document.hidden;
        tl.paused(reducedMotion || userPaused || !started || visibleRatio < 0.3 || document.hidden);
        if (visible !== wasVisible) {
            wasVisible = visible;
            view?.setActive(visible);
        }
    }

    let currentChapter = -1;
    function updateChapters() {
        const t = tl.time();
        CHAPTERS.forEach((chapterStart, i) => {
            const end = CHAPTERS[i + 1] ?? DURATION;
            gsap.set(fills[i], { scaleX: Math.min(1, Math.max(0, (t - chapterStart) / (end - chapterStart))) });
        });
        const current = CHAPTERS.findLastIndex((chapterStart) => t >= chapterStart);
        if (current !== currentChapter) {
            currentChapter = current;
            chapterBtns.forEach((b, i) => {
                b.toggleAttribute('data-current', i === current);
                if (i === current) b.setAttribute('aria-current', 'step');
                else b.removeAttribute('aria-current');
            });
            captions.forEach((c, i) => { c.hidden = i !== current; });
        }
    }
    tl.eventCallback('onUpdate', () => { sync(); updateChapters(); });

    function seekToChapter(i) {
        started = true;
        // Without motion, show how the chapter ends instead of its empty start
        const end = (CHAPTERS[i + 1] ?? DURATION - 1) - 0.05;
        tl.seek(reducedMotion ? end : CHAPTERS[i]);
        sync();
        updateChapters();
    }
    chapterBtns.forEach((btn, i) => btn.addEventListener('click', () => {
        seekToChapter(i);
        apply();
    }));

    // Hero "See how it works": the link scrolls here; the story starts over
    document.querySelector('[data-demo-replay]')?.addEventListener('click', () => {
        userPaused = false;
        setPauseLabel();
        seekToChapter(0);
        apply();
    });

    function setPauseLabel() {
        const lang = document.documentElement.lang === 'en' ? 'En' : 'Id';
        const word = userPaused ? 'Play' : 'Pause';
        pauseBtn.setAttribute('aria-label', pauseBtn.dataset[`label${word}${lang}`]);
        pauseBtn.setAttribute('aria-pressed', String(userPaused));
        pauseBtn.querySelector('[data-icon-pause]').classList.toggle('hidden', userPaused);
        pauseBtn.querySelector('[data-icon-play]').classList.toggle('hidden', !userPaused);
    }
    pauseBtn.addEventListener('click', () => {
        userPaused = !userPaused;
        setPauseLabel();
        apply();
    });
    // Nothing plays on its own under reduced motion, so pause means nothing
    if (reducedMotion) pauseBtn.hidden = true;

    // Language switch: typed text and scroll limits follow; lang.js runs first
    document.querySelectorAll('[data-lang-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => setTimeout(() => {
            sync();
            setPauseLabel();
            const lang = btn.dataset.langToggle;
            chapterBtns.forEach((b) => {
                const label = b.querySelector('[data-chapter-label]');
                b.setAttribute('aria-label', label.dataset[lang] ?? label.textContent);
            });
        }));
    });

    if (reducedMotion) seekToChapter(0);
    updateChapters();
    setPauseLabel();

    new IntersectionObserver((entries) => {
        visibleRatio = entries[0].isIntersecting ? entries[0].intersectionRatio : 0;
        if (visibleRatio >= 0.6) started = true;
        apply();
    }, { threshold: [0, 0.3, 0.6] }).observe(stage);
    document.addEventListener('visibilitychange', apply);
    apply();
}

// Section reveals below the demo (reveal.js). Same GSAP chunk, same "after load"
// rule. Only when the CSS reveal is on (JS + motion allowed); not on Save-Data,
// where the plain CSS fade-up stays.
function startReveal() {
    if (!document.documentElement.classList.contains('bd-reveal-on') || navigator.connection?.saveData) return;
    import('./reveal.js').then((m) => m.initReveal()).catch(() => {});
}

function onLoad() {
    startReveal();
    if (stage) start();
}

if (document.readyState === 'complete') onLoad();
else window.addEventListener('load', onLoad, { once: true });
