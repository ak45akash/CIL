// Mouse-move parallax: layers inside [data-mouse-parallax] drift gently
// against the cursor, each by its data-parallax-depth (px at the edges).
// Disabled for reduced-motion and touch/coarse pointers; transform-only,
// smoothed with requestAnimationFrame, so it stays cheap.
export function initMouseParallax() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (!window.matchMedia('(pointer: fine)').matches) return;

    document.querySelectorAll('[data-mouse-parallax]').forEach((root) => {
        const layers = [...root.querySelectorAll('[data-parallax-depth]')].map((el) => ({
            el,
            depth: parseFloat(el.dataset.parallaxDepth) || 10,
            x: 0,
            y: 0,
            tx: 0,
            ty: 0,
        }));
        if (!layers.length) return;

        let raf = null;
        const tick = () => {
            let moving = false;
            layers.forEach((layer) => {
                layer.x += (layer.tx - layer.x) * 0.06;
                layer.y += (layer.ty - layer.y) * 0.06;
                if (Math.abs(layer.tx - layer.x) > 0.05 || Math.abs(layer.ty - layer.y) > 0.05) moving = true;
                layer.el.style.transform = `translate3d(${layer.x.toFixed(2)}px, ${layer.y.toFixed(2)}px, 0)`;
            });
            raf = moving ? requestAnimationFrame(tick) : null;
        };
        const kick = () => {
            if (!raf) raf = requestAnimationFrame(tick);
        };

        root.addEventListener('pointermove', (event) => {
            const rect = root.getBoundingClientRect();
            const nx = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
            const ny = ((event.clientY - rect.top) / rect.height - 0.5) * 2;
            layers.forEach((layer) => {
                layer.tx = -nx * layer.depth;
                layer.ty = -ny * layer.depth * 0.6;
            });
            kick();
        });

        root.addEventListener('pointerleave', () => {
            layers.forEach((layer) => {
                layer.tx = 0;
                layer.ty = 0;
            });
            kick();
        });
    });
}
