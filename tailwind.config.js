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
                // Jost es la alternativa gratuita más cercana a Futura, la tipografía de la marca.
                marca: ['Jost', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                marca: {
                    crema: '#EEE9DF',
                    arena: '#C9C1B1',
                    azul: '#2C3B4D',
                    noche: '#1B2632',
                    naranja: '#FFB162',
                    terracota: '#A35139',
                },
                // Breeze usa "indigo" en enlaces, anillos de enfoque y menús activos.
                // Se redefine con el azul de la marca para que login, perfil y admin la hereden.
                indigo: {
                    50: '#EEF1F5',
                    100: '#DCE3EB',
                    400: '#5B7391',
                    500: '#2C3B4D',
                    600: '#2C3B4D',
                    700: '#1B2632',
                    800: '#1B2632',
                },
            },
        },
    },

    plugins: [forms],
};