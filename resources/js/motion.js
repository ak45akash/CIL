// Subtle scroll reveals and hero parallax. Loaded only when the page has
// [data-reveal] / [data-parallax] elements, and never for reduced-motion users.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export function initMotion() {
    const hero = document.querySelector('[data-hero]');
    if (hero) {
        gsap.from(hero.children, { y: 18, opacity: 0, duration: 0.9, ease: 'power2.out', stagger: 0.08 });
    }

    gsap.utils.toArray('[data-reveal]').forEach((el) => {
        gsap.from(el, {
            y: 24,
            opacity: 0,
            duration: 0.8,
            ease: 'power2.out',
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
        });
    });

    gsap.utils.toArray('[data-parallax]').forEach((el) => {
        gsap.to(el, {
            yPercent: 8,
            ease: 'none',
            scrollTrigger: { trigger: el.parentElement, start: 'top top', end: 'bottom top', scrub: true },
        });
    });
}
