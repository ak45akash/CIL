import '@fontsource-variable/inter';
import '@fontsource-variable/playfair-display';
import Alpine from 'alpinejs';
import { initCopyProtection } from './copy-protection.js';
import { initHeroSlider } from './hero-slider.js';
import { initTheme } from './theme.js';
import { initMouseParallax } from './mouse-parallax.js';

window.Alpine = Alpine;
Alpine.start();

// Public-site copy protection (no-op without the layout's marker attribute).
initCopyProtection();

// Homepage hero headline rotation (no-op off the homepage).
initHeroSlider();
initTheme();
initMouseParallax();

// Autoplay videos (videography result pages): some mobile browsers ignore the
// autoplay attribute alone, so set muted as a property and ask explicitly.
// If the browser still refuses (low power / data saver), controls remain.
document.querySelectorAll('video[autoplay]').forEach((video) => {
    video.muted = true;
    const attempt = video.play();
    if (attempt) {
        attempt.catch(() => {});
    }
});

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!reduceMotion && document.querySelector('[data-reveal], [data-reveal-group], [data-count], [data-parallax], [data-hero]')) {
    import('./motion.js').then(({ initMotion }) => initMotion());
}
