// Scroll reveals, stagger groups, counters and hero parallax. Loaded only
// when the page has motion hooks, and never for reduced-motion users
// (app.js checks the media query before importing this chunk).
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export function initMotion() {
    const hero = document.querySelector('[data-hero]');
    if (hero) {
        // Gentle rise only: the headline is never fully invisible, so the hero
        // never flashes blank (diamond only) while the animation runs.
        gsap.from(hero.children, { y: 18, opacity: 0.35, duration: 0.85, ease: 'power3.out', stagger: 0.09 });
    }

    // Single elements fade up as they enter.
    gsap.utils.toArray('[data-reveal]').forEach((el) => {
        gsap.from(el, {
            y: 28,
            opacity: 0,
            duration: 0.85,
            ease: 'power3.out',
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
        });
    });

    // Card/step grids stagger in together.
    gsap.utils.toArray('[data-reveal-group]').forEach((group) => {
        gsap.from(group.children, {
            y: 34,
            opacity: 0,
            duration: 0.8,
            ease: 'power3.out',
            stagger: 0.1,
            scrollTrigger: { trigger: group, start: 'top 86%', once: true },
        });
    });

    // Gold hairlines under section eyebrows grow from the left.
    gsap.utils.toArray('[data-hairline]').forEach((el) => {
        gsap.from(el, {
            scaleX: 0,
            duration: 0.9,
            ease: 'power3.out',
            scrollTrigger: { trigger: el, start: 'top 90%', once: true },
        });
    });

    // Homepage counters count up once, landing on the exact approved figure
    // (the server already rendered the final number for no-JS visitors).
    gsap.utils.toArray('[data-count]').forEach((el) => {
        const target = Number.parseInt(el.dataset.count, 10);
        if (!Number.isFinite(target) || target <= 0) return;
        const state = { value: 0 };
        gsap.to(state, {
            value: target,
            duration: 1.8,
            ease: 'power2.out',
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
            onUpdate: () => {
                el.textContent = Math.round(state.value).toLocaleString('en-IN');
            },
            onComplete: () => {
                el.textContent = target.toLocaleString('en-IN');
            },
        });
    });

    gsap.utils.toArray('[data-parallax]').forEach((el) => {
        gsap.to(el, {
            yPercent: 10,
            ease: 'none',
            scrollTrigger: { trigger: el.parentElement, start: 'top top', end: 'bottom top', scrub: true },
        });
    });
}
