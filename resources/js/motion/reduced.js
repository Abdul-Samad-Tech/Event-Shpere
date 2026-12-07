import { motionPreset } from './presets';

export const prefersReducedMotion = () => {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
};

export const pressSpring = motionPreset.subtle.spring;

export const tiltSpring = motionPreset.expressive.spring;

export const magneticSpring = motionPreset.standard.spring;

export const claimTransform = (el) => {
    const count = Number(el.dataset.motionTransform || 0) + 1;
    el.dataset.motionTransform = String(count);

    if (count === 1) {
        el.dataset.motionLift = el.classList.contains('hover:-translate-y-0.5') ? '1' : '';
        el.classList.remove('hover:-translate-y-0.5', 'active:translate-y-0');
        el.style.transitionProperty = 'background-color, box-shadow, color, opacity';
    }

    return () => {
        const next = Number(el.dataset.motionTransform || 1) - 1;

        if (next > 0) {
            el.dataset.motionTransform = String(next);

            return;
        }

        delete el.dataset.motionTransform;
        el.style.transitionProperty = '';

        if (el.dataset.motionLift === '1') {
            el.classList.add('hover:-translate-y-0.5');
        }

        delete el.dataset.motionLift;
    };
};
