import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/View/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans Variable"', '"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono Variable"', '"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                // Royal blue: warna aksi utama.
                brand: {
                    50: '#eef3ff',
                    100: '#dce6fe',
                    200: '#bfd1fd',
                    300: '#93b2fb',
                    400: '#6089f6',
                    500: '#3d65ef',
                    600: '#2648d8',
                    700: '#1f39b4',
                    800: '#1f3292',
                    900: '#1e2f74',
                    950: '#161d45',
                },
                // Navy: sidebar dan elemen identitas.
                navy: {
                    700: '#1c2f5e',
                    800: '#14244b',
                    900: '#0e1a38',
                    950: '#09112a',
                },
                // Biru muda untuk aksen dan seri data kedua.
                accent: {
                    50: '#eff8ff',
                    100: '#dbeffe',
                    400: '#4cb0f5',
                    500: '#2196e6',
                    600: '#1277c4',
                },
                canvas: '#f4f6fa',
            },
            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
            },
            boxShadow: {
                panel: '0 1px 2px 0 rgb(15 23 42 / 0.04)',
                overlay: '0 12px 32px -8px rgb(15 23 42 / 0.25)',
            },
        },
    },

    plugins: [forms],
};
