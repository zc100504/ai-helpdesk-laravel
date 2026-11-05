// The demo's story as one GSAP timeline. Works by seeking: chapter clicks jump
// anywhere, in either direction, so everything must be a tween or a set.
import { gsap } from 'gsap';

// Chapter start times in timeline seconds; DURATION includes the hold + fade
// before looping. PLAYBACK_SPEED 1.25 makes one full loop about 25 real seconds.
export const CHAPTERS = [0, 4.2, 9.2, 12.2, 18.4, 24.6];
export const DURATION = 31.6;
export const PLAYBACK_SPEED = 1.25;

export function buildTimeline(root, state) {
    const all = (selector) => gsap.utils.toArray(root.querySelectorAll(selector));
    const lang = () => (document.documentElement.lang === 'en' ? 'en' : 'id');

    // ── Typed text + fake scrolling ─ driven by a progress value and written
    // out in sync(), so they follow language changes even while paused.
    const typed = {};
    all('[data-type]').forEach((el) => {
        const key = el.dataset.type;
        (typed[key] ??= { els: [], p: 0 }).els.push(el);
    });
    const scrolled = {};
    all('[data-scroll]').forEach((el) => {
        const key = el.dataset.scroll;
        (scrolled[key] ??= { els: [], p: 0 }).els.push(el);
    });

    function sync() {
        const l = lang();
        Object.values(typed).forEach(({ els, p }) => els.forEach((el) => {
            const text = el.dataset[l === 'en' ? 'typeEn' : 'typeId'];
            const next = text.slice(0, Math.round(p * text.length));
            if (el.textContent !== next) el.textContent = next;
        }));
        Object.values(scrolled).forEach(({ els, p }) => els.forEach((el) => {
            const max = Math.max(0, el.offsetHeight - el.parentElement.clientHeight);
            el.dataset.scrollY = String(p * max);
            el.style.transform = `translateY(${-p * max}px)`;
        }));
        placeTapDot();
    }

    // ── Tap marker: shows what is being pressed. Positioned from layout offsets
    // (the screen itself is under a 3D transform), minus the fake scroll.
    const dot = root.querySelector('[data-tap-dot]');
    const tapTargets = [];
    const tapState = { i: -1 };
    function placeTapDot() {
        const target = tapTargets[tapState.i];
        if (!target) return;
        let x = target.offsetWidth / 2;
        let y = target.offsetHeight / 2;
        for (let el = target; el && el !== dot.offsetParent; el = el.offsetParent) {
            x += el.offsetLeft;
            y += el.offsetTop;
        }
        y -= Number(target.closest('[data-scroll]')?.dataset.scrollY ?? 0);
        dot.style.left = `${x}px`;
        dot.style.top = `${y}px`;
    }

    // ── Starting state ──
    gsap.set(all('[data-scene="form"], [data-scene="status"]'), { autoAlpha: 0 });
    gsap.set(all('[data-bubble], [data-thinking], [data-banner], [data-frozen], [data-ph-frozen], [data-history], [data-ai-badge], [data-tap-dot]'), { autoAlpha: 0 });
    gsap.set(all('[data-status="in_progress"], [data-status="resolved"], [data-resolution], [data-rated]'), { autoAlpha: 0 });
    gsap.set(all('[data-rate-submit]'), { opacity: 0.4 });

    const tl = gsap.timeline({ paused: true, repeat: -1, defaults: { ease: 'power2.out' }, onUpdate: sync });

    const type = (key, at, duration) => tl.to(typed[key], { p: 1, duration, ease: 'none' }, at);
    const scroll = (key, at, duration = 0.8) => tl.to(scrolled[key], { p: 1, duration, ease: 'power2.inOut' }, at);
    // immediateRender off: fromTo would otherwise apply its "from" at build time
    const show = (selector, at, duration = 0.45) => tl.fromTo(all(selector), { autoAlpha: 0, y: 10 }, { autoAlpha: 1, y: 0, duration, immediateRender: false }, at);
    const hide = (selector, at, duration = 0.25) => tl.to(all(selector), { autoAlpha: 0, duration }, at);

    // Marker arrives on the [data-press] with this index in the scene, then presses it
    function tap(scene, index, at) {
        const button = root.querySelectorAll(`[data-scene="${scene}"] [data-press]`)[index];
        tapTargets.push(button);
        tl.set(tapState, { i: tapTargets.length - 1 }, at - 0.6);
        tl.fromTo(dot, { autoAlpha: 0, scale: 1.6 }, { autoAlpha: 1, scale: 1, duration: 0.35, immediateRender: false }, at - 0.55);
        tl.to(dot, { scale: 0.75, duration: 0.1, yoyo: true, repeat: 1, ease: 'power1.inOut' }, at);
        tl.to(dot, { autoAlpha: 0, duration: 0.25 }, at + 0.3);
        tl.to(button, { scale: 0.94, duration: 0.1, yoyo: true, repeat: 1, ease: 'power1.inOut' }, at);
        tl.fromTo(button.querySelector('[data-ripple]'), { opacity: 0.8, scale: 0.2 }, { opacity: 0, scale: 1.6, duration: 0.5, immediateRender: false }, at);
    }

    // 3D-only particle moments (state is ignored by the flat version)
    const burst = (key, at, duration) => tl.fromTo(state, { [key]: 0 }, { [key]: 1, duration, ease: 'none', immediateRender: false }, at);

    // The first frame of every loop, so the restart never snaps on (see the end)
    const fade = all('[data-fade]');
    tl.fromTo(fade, { opacity: 0 }, { opacity: 1, duration: 0.6, ease: 'sine.inOut', immediateRender: false }, 0);

    // ── 1. Villager types and sends ──
    hide('[data-ph]', 0.8, 0.1);
    type('input', 0.9, 2.3);
    tap('chat', 1, 3.3);
    tl.set(typed.input, { p: 0 }, 3.5);
    hide('[data-welcome]', 3.5);
    show('[data-bubble]', 3.55);
    show('[data-history]', 3.6);
    show('[data-ph]', 3.6, 0.2);

    // ── 2. Sari thinks, then answers ──
    tl.to(all('[data-thinking]'), { autoAlpha: 1, duration: 0.2 }, 4.3);
    hide('[data-thinking]', 5.6, 0.15);
    type('reply', 5.7, 3);

    // ── 3. Suggests a report; the chat closes ──
    show('[data-banner]', 9.4, 0.6);
    hide('[data-ph]', 9.9);
    show('[data-frozen], [data-ph-frozen]', 9.9);
    tap('chat', 0, 11.6);

    // ── 4. Form arrives filled in by the AI ──
    tl.to(all('[data-scene="form"]'), { autoAlpha: 1, duration: 0.45 }, 12.2);
    tl.fromTo(all('[data-ai-badge]'), { scale: 0.7, autoAlpha: 0 }, { scale: 1, autoAlpha: 1, duration: 0.4, ease: 'back.out(2.5)', immediateRender: false }, 12.8);
    burst('sparkle', 12.8, 1.8);
    type('subject', 13.1, 0.9);
    type('detail', 14.1, 2.2);
    scroll('form', 16.5);
    tap('form', 0, 17.7);

    // ── 5. Status moves as staff work on it ──
    tl.to(all('[data-scene="status"]'), { autoAlpha: 1, duration: 0.45 }, 18.4);

    const steps = all('[data-step]');
    const stepState = (index, state, at) => tl.set(steps.filter((el) => [...el.parentElement.querySelectorAll('[data-step]')].indexOf(el) === index), { attr: { 'data-state': state } }, at);

    tl.to(all('[data-fill]'), { width: '66.67%', duration: 1, ease: 'power1.inOut' }, 20);
    stepState(1, 'done', 20);
    stepState(2, 'current', 21);
    hide('[data-status="open"]', 21);
    show('[data-status="in_progress"]', 21);

    tl.to(all('[data-fill]'), { width: '100%', duration: 1, ease: 'power1.inOut' }, 22.4);
    stepState(2, 'done', 22.4);
    stepState(3, 'done', 23.4);
    hide('[data-status="in_progress"]', 23.4);
    show('[data-status="resolved"]', 23.4);
    show('[data-resolution]', 23.6);

    // ── 6. Rates the result ──
    scroll('status', 24.6);
    tl.to(all('[data-star]'), { color: '#FBBF24', duration: 0.15, stagger: 0.14, ease: 'none' }, 25.7);
    burst('stars', 26.3, 1.7);
    type('comment', 26.7, 1);
    tl.to(all('[data-rate-submit]'), { opacity: 1, duration: 0.25 }, 26.6);
    tap('status', 0, 28);
    hide('[data-rate-form]', 28.3);
    show('[data-rated]', 28.35);

    // Hold, then fade out; the story resets while invisible and fades back in at
    // the start of the next loop
    tl.to(fade, { opacity: 0, duration: 0.6, ease: 'sine.inOut' }, DURATION - 0.7);
    tl.to({}, { duration: 0 }, DURATION);

    sync();
    return { tl, sync };
}
