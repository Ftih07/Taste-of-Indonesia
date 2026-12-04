import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Design tokens taken from the original site: orange #ff8243 accent,
 * navy #0d0d25 text, light #f3f3f5 surfaces, Playfair Display headings
 * and Poppins body text.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './resources/js/**/*.js',
        './app/View/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#fff5f0',
                    100: '#ffe8dc',
                    200: '#ffcdb4',
                    300: '#ffab84',
                    400: '#ff9461',
                    500: '#ff8243',
                    600: '#f0641f',
                    700: '#c74c13',
                    800: '#9e3d14',
                    900: '#7f3414',
                },
                ink: {
                    DEFAULT: '#0d0d25',
                    soft: '#3b3b52',
                    muted: '#6b6b80',
                },
                sand: '#f3f3f5',
                saffron: '#fcbc30',
            },
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
                display: ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
            },
            boxShadow: {
                card: '0 1px 2px rgb(13 13 37 / 0.04), 0 8px 24px -8px rgb(13 13 37 / 0.12)',
            },
        },
    },
    plugins: [forms],
};
