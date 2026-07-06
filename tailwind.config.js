import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            colors: {
                brand: {
                    black: '#0a0a0a',
                    beige: '#f2efe9',
                    orange: '#ff6b35',
                    magenta: '#e8348f',
                    purple: '#5b3df0',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Anton', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
