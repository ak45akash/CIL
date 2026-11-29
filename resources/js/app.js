import '@fontsource-variable/inter';
import '@fontsource-variable/playfair-display';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!reduceMotion && document.querySelector('[data-reveal], [data-parallax], [data-hero]')) {
    import('./motion.js').then(({ initMotion }) => initMotion());
}
