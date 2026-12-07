const supportsScrollDriven = () => {
    try {
        return CSS.supports('animation-timeline', 'view()');
    } catch {
        return false;
    }
};

export const bootHowProgress = () => {
    if (supportsScrollDriven()) {
        return;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const fill = document.querySelector('[data-how-line]');
    const track = fill?.closest('.es-how-track');

    if (!fill || !track) {
        return;
    }

    let ticking = false;

    const update = () => {
        ticking = false;
        const rect = track.getBoundingClientRect();
        const vh = window.innerHeight;
        const progress = Math.min(1, Math.max(0, (vh * 0.85 - rect.top) / (rect.height * 0.7 + vh * 0.35)));
        fill.style.setProperty('--es-how-p', progress.toFixed(3));
    };

    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    update();
};
