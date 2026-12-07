import { haptic } from '../motion/gestures';
import { prefersReducedMotion } from '../motion/reduced';

let lastCelebratedAt = 0;

export const celebrateCheckIn = (ok = true) => {
    if (prefersReducedMotion()) {
        return;
    }

    const now = Date.now();

    if (now - lastCelebratedAt < 1200) {
        return;
    }

    lastCelebratedAt = now;

    haptic(ok ? 40 : [20, 40, 20]);

    const AudioContext = window.AudioContext || window.webkitAudioContext;

    if (!AudioContext) {
        return;
    }

    try {
        const context = new AudioContext();
        const tone = context.createOscillator();
        const gain = context.createGain();
        tone.type = 'sine';
        tone.frequency.value = ok ? 880 : 220;
        gain.gain.setValueAtTime(0.0001, context.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.05, context.currentTime + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 0.16);
        tone.connect(gain);
        gain.connect(context.destination);
        tone.start();
        tone.stop(context.currentTime + 0.18);
        tone.onended = () => {
            context.close().catch(() => {});
        };
    } catch {
        // A missing audio device still leaves the visible confirmation.
    }
};
