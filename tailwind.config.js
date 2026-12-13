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
            colors: {
                'sp-navy': '#14213D',
                'sp-emerald': '#10B981',
                'sp-blue': '#2563EB',
                'sp-violet': '#8B5CF6',
                'sp-orange': '#F97316',
                'sp-red': '#EF4444',
                'sp-turquoise': '#06B6D4',
                'sp-yellow': '#EAB308',
                'sp-pink': '#EC4899',
                'sp-indigo': '#6366F1',
                'sp-green-dark': '#15803D',
                'sp-slate': '#64748B',
            },
        },
    },

    plugins: [forms],
};
