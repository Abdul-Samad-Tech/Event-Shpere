import './a11y/menu-key';
import { bootLiquidGlass } from './ui/liquid-glass';
import { bootShellChrome } from './ui/shell-chrome';
import { bootHeroScene } from './welcome/hero-scene';
import { registerBentoSpotlight } from './ui/bento-spotlight';
import { bootHowProgress } from './welcome/how-progress';

bootLiquidGlass();
bootShellChrome();
bootHowProgress();

const bootAlpine = async () => {
    const [{ default: Alpine }, { createNumberTicker }, { registerReveal }, { registerStagger }, { registerTactile }, { registerTilt }, { createEventRail, createVoiceRail }] = await Promise.all([
        import('alpinejs'),
        import('./live/number-ticker'),
        import('./motion/reveal'),
        import('./motion/stagger'),
        import('./tactile'),
        import('./motion/tilt'),
        import('./welcome/event-rail'),
    ]);

    Alpine.data('numberTicker', createNumberTicker);
    Alpine.data('eventRail', createEventRail);
    Alpine.data('voiceRail', createVoiceRail);

    document.addEventListener('alpine:init', () => {
        registerReveal(Alpine);
        registerStagger(Alpine);
        registerTactile(Alpine);
        registerTilt(Alpine);
        registerBentoSpotlight(Alpine);
    });

    window.Alpine = Alpine;
    Alpine.start();
};

const whenReady = (fn) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fn, { once: true });

        return;
    }

    fn();
};

const scheduleIdle = (fn, timeout = 1200) => {
    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(fn, { timeout });

        return;
    }

    window.setTimeout(fn, 200);
};

whenReady(() => {
    scheduleIdle(() => bootAlpine().catch(() => {}));
});

const scheduleHero = (fn) => {
    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(fn, { timeout: 2500 });

        return;
    }

    window.setTimeout(fn, 400);
};

scheduleHero(() => bootHeroScene());
