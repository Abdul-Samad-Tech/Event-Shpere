export const motionPreset = {
    subtle: {
        duration: 0.16,
        ease: [0.4, 0, 0.2, 1],
        spring: { type: 'spring', stiffness: 520, damping: 40, mass: 0.7 },
    },
    standard: {
        duration: 0.28,
        ease: [0.22, 1, 0.36, 1],
        spring: { type: 'spring', stiffness: 380, damping: 36 },
    },
    expressive: {
        duration: 0.48,
        ease: [0.16, 1, 0.3, 1],
        spring: { type: 'spring', stiffness: 280, damping: 22 },
    },
};
