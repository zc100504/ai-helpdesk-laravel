// Landing page section reveals (#tentang, #fitur, CTA), done with the same GSAP
// the hero demo already loads, so the page moves with one easing all the way down.
//
// Hand-off with the inline script in home.blade.php: that script hides every
// [data-reveal] (CSS, only when html.bd-reveal-on) and reveals it with a CSS
// fade-up as it enters. Once this module has loaded it sets window.bdRevealEnter
// and the inline observer calls it instead, so sections that come into view
// AFTER GSAP is ready get the richer version. If this never loads, the CSS one
// still shows everything. Each element plays once: no scrubbing, no pinning.
import { gsap } from 'gsap';

const EASE = 'power3.out';

// Lines of a block (eyebrow → heading → paragraph) rise one after the other
function stagger(el, delay) {
    const items = el.children.length > 1 ? [...el.children] : [el];
    return gsap.timeline({ delay })
        .from(items, { autoAlpha: 0, y: 22, duration: 0.75, ease: EASE, stagger: 0.1, clearProps: 'transform,opacity,visibility' });
}

// Feature card lands, then its icon pops and its line draws itself
function card(el, delay) {
    const icon = el.querySelector('[data-reveal-icon]');
    const paths = icon ? [...icon.querySelectorAll('path')] : [];
    const tl = gsap.timeline({ delay })
        .from(el, { autoAlpha: 0, y: 34, duration: 0.8, ease: EASE, clearProps: 'transform,opacity,visibility' });
    if (!icon) return tl;

    tl.from(icon, { scale: 0.55, rotate: -10, autoAlpha: 0, duration: 0.6, ease: 'back.out(2.2)', clearProps: 'transform,opacity,visibility' }, 0.3);
    paths.forEach((p) => {
        const len = p.getTotalLength();
        gsap.set(p, { strokeDasharray: len, strokeDashoffset: len });
    });
    tl.to(paths, { strokeDashoffset: 0, duration: 0.9, ease: 'power2.inOut', clearProps: 'strokeDasharray,strokeDashoffset' }, 0.4);
    return tl;
}

// CTA: the block settles in from slightly smaller, its lines follow
function cta(el, delay) {
    return gsap.timeline({ delay })
        .from(el, { scale: 0.96, autoAlpha: 0, duration: 0.9, ease: 'power2.out', clearProps: 'transform,opacity,visibility' })
        .from([...el.children], { y: 16, autoAlpha: 0, duration: 0.7, ease: EASE, stagger: 0.1, clearProps: 'transform,opacity,visibility' }, 0.15);
}

const KINDS = { stagger, card, cta };

export function initReveal() {
    window.bdRevealEnter = (el) => {
        // Take over from the CSS fade: show the wrapper with no transition, and
        // GSAP's from() hides the parts it animates in the same frame (no flash)
        el.classList.add('bd-gsap', 'is-in');
        const i = parseFloat(getComputedStyle(el).getPropertyValue('--i')) || 0;
        (KINDS[el.dataset.reveal] ?? stagger)(el, i * 0.12);
    };
}
