import { loadMotion } from './load';
import { prefersReducedMotion } from './reduced';
import { registerMagnetic } from './magnetic';
import { registerNavigateTransitions } from './navigate';
import { registerGestures } from './gestures';
import { registerMicroInteractions } from './micro';
import { registerPress } from './press';
import { registerTactile } from '../tactile';
import { registerReveal } from './reveal';
import { registerStagger } from './stagger';
import { registerTilt } from './tilt';

let registered = false;

const registerMotion = () => {
    if (registered || !window.Alpine) {
        return;
    }

    registered = true;
    registerReveal(window.Alpine);
    registerStagger(window.Alpine);
    registerTilt(window.Alpine);
    registerMagnetic(window.Alpine);
    registerPress(window.Alpine);
    registerTactile(window.Alpine);
    registerGestures(window.Alpine);
    registerMicroInteractions(window.Alpine);
};

document.addEventListener('alpine:init', registerMotion);
registerMotion();
registerNavigateTransitions();

const prefetchMotion = () => {
    if (prefersReducedMotion()) {
        return;
    }

    loadMotion().catch(() => {});
};

if ('requestIdleCallback' in window) {
    window.requestIdleCallback(prefetchMotion, { timeout: 2500 });
} else {
    window.setTimeout(prefetchMotion, 1500);
}
