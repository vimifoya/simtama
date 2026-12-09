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
                navy: { DEFAULT: '#151B54', 50: '#EEF0FA', 100: '#C5CAE9', 600: '#1F2A8A', 700: '#212A70', 800: '#151B54', 900: '#0B1040' },
                gold: { DEFAULT: '#FFD100', 600: '#F2C200' },
            },
        },
    },

    plugins: [forms],
};
