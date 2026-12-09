import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                surface: '#F3F5FB',
                navy: { DEFAULT: '#151B54', 50: '#EEF0FA', 100: '#C5CAE9', 300: '#7C86C9', 600: '#26318F', 700: '#1C2470', 800: '#151B54', 900: '#0B1040', 950: '#070A2B' },
                gold: { DEFAULT: '#FFD100', 50: '#FFF9DB', 600: '#F2C200', 700: '#D9AE00' },
            },
            keyframes: {
                muncul: { from: { opacity: 0, transform: 'translateY(-4px)' }, to: { opacity: 1, transform: 'none' } },
            },
            animation: {
                muncul: 'muncul .18s ease-out',
            },
        },
    },

    plugins: [forms],
};
