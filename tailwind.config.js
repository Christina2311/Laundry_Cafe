import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            // 16px is the smallest text used on any screen.
            fontSize: {
                xs: ['1rem', { lineHeight: '1.375rem' }],
                sm: ['1rem', { lineHeight: '1.5rem' }],
            },
        },
    },

    plugins: [forms],
};
