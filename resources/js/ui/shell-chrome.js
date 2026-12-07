import { motionPreset } from '../motion/presets';

export const bootShellChrome = () => {
    const root = document.documentElement;
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const apply = () => {
        const preset = motionPreset.standard;
        root.style.setProperty('--es-nav-duration', motion.matches ? '0ms' : `${preset.duration * 1000}ms`);
        root.style.setProperty('--es-nav-ease', `cubic-bezier(${preset.ease.join(', ')})`);
    };

    apply();

    if (typeof motion.addEventListener === 'function') {
        motion.addEventListener('change', apply);
    }
};
