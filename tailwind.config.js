import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // El modo oscuro se activa con la clase "dark" en <html> (la cambia el botón del encabezado).
    darkMode: 'class',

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

                // Roles de color del sitio público. Cada uno vale algo distinto en modo claro y en modo oscuro;
                // los valores están en resources/css/app.css. Las vistas usan estos nombres, no grises fijos.
                lienzo: 'rgb(var(--c-lienzo) / <alpha-value>)',               // fondo de la página
                bloque: 'rgb(var(--c-bloque) / <alpha-value>)',               // tarjetas, portada y bloques destacados
                tinta: 'rgb(var(--c-tinta) / <alpha-value>)',                 // títulos y texto principal
                cuerpo: 'rgb(var(--c-cuerpo) / <alpha-value>)',               // texto de lectura
                suave: 'rgb(var(--c-suave) / <alpha-value>)',                 // texto secundario
                tenue: 'rgb(var(--c-tenue) / <alpha-value>)',                 // migas de pan, contadores, notas
                'linea-suave': 'rgb(var(--c-linea-suave) / <alpha-value>)',   // separadores discretos
                linea: 'rgb(var(--c-linea) / <alpha-value>)',                 // bordes de tarjetas y listas
                'linea-fuerte': 'rgb(var(--c-linea-fuerte) / <alpha-value>)', // bordes de botones con contorno
                realce: 'rgb(var(--c-realce) / <alpha-value>)',               // fondo al pasar el cursor o en el elemento activo
                enfasis: 'rgb(var(--c-enfasis) / <alpha-value>)',             // enlaces, iconos y datos de marca
                detalle: 'rgb(var(--c-detalle) / <alpha-value>)',             // viñetas, palomitas y números de pasos
                boton: 'rgb(var(--c-boton) / <alpha-value>)',                 // fondo del botón principal
                'boton-texto': 'rgb(var(--c-boton-texto) / <alpha-value>)',   // texto del botón principal
                'boton-hover': 'rgb(var(--c-boton-hover) / <alpha-value>)',   // botón principal al pasar el cursor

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
