import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: {
                    50: '#ECFDF5',
                    100: '#D1FAE5',
                    600: '#059669',
                    700: '#047857',
                    800: '#065F46',
                },
                accent: {
                    500: '#F59E0B',
                    600: '#D97706',
                },
            },
        },
    },

    plugins: [forms],
};
