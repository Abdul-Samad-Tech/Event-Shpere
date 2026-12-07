import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', ...defaultTheme.fontFamily.serif],
            },
            borderRadius: {
                es: 'var(--es-radius)',
                'es-sm': 'var(--es-radius-sm)',
                'es-lg': 'var(--es-radius-lg)',
                'es-1': 'var(--es-radius-1)',
                'es-2': 'var(--es-radius-2)',
                'es-3': 'var(--es-radius-3)',
                'es-4': 'var(--es-radius-4)',
            },
            boxShadow: {
                es: 'var(--es-shadow)',
                'es-sm': 'var(--es-shadow-sm)',
                'es-1': 'var(--es-shadow-1)',
                'es-2': 'var(--es-shadow-2)',
                'es-3': 'var(--es-shadow-3)',
                'es-4': 'var(--es-shadow-4)',
            },
            backdropBlur: {
                es: 'var(--es-glass-blur)',
                'es-sm': 'var(--es-glass-blur-sm)',
                'es-lg': 'var(--es-glass-blur-lg)',
            },
            transitionDuration: {
                subtle: 'var(--es-duration-subtle)',
                standard: 'var(--es-duration-standard)',
                expressive: 'var(--es-duration-expressive)',
            },
            transitionTimingFunction: {
                subtle: 'var(--es-ease-subtle)',
                standard: 'var(--es-ease-standard)',
                expressive: 'var(--es-ease-expressive)',
            },
            colors: {
                surface: {
                    base: 'var(--es-surface-base)',
                    raised: 'var(--es-surface-raised)',
                    glass: 'var(--es-surface-glass)',
                    overlay: 'var(--es-surface-overlay)',
                },
                navy: {
                    900: '#071a28',
                    800: '#0a2a38',
                },
                coral: {
                    50: '#fff5f3',
                    100: '#ffe8e4',
                    200: '#ffd1c9',
                    300: '#ffb0a3',
                    400: '#f57f6c',
                    500: '#e85d4c',
                    600: '#d14332',
                    700: '#af3426',
                    800: '#912f25',
                    900: '#782c24',
                    950: '#41130f',
                },
            },
        },
    },

    plugins: [forms],
};
