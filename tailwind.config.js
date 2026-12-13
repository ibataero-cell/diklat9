/** @type {import('tailwindcss').Config} */
module.exports = {
    darkMode: 'class',
    content: [
        './*.php',
        './includes/**/*.php',
        './includes/partials/**/*.php',
        './assets/js/*.js'
    ],
    theme: {
        extend: {
            colors: {
                navy: {
                    DEFAULT: '#214779',
                    50: '#f2f6fb',
                    100: '#e9eff7',
                    500: '#3d72b5',
                    600: '#2f5f9e',
                    700: '#214779',
                    800: '#1a3d66',
                    900: '#143459',
                    950: '#0d2340'
                },
                gold: {
                    light: '#e6cf9c',
                    DEFAULT: '#c9a45c',
                    strong: '#b08a3e',
                    ink: '#8a6a22',
                    soft: '#f6ecd6'
                },
                ivory: '#f7f9fc',
                ink: '#142033',
                muted: '#5f6f88',
                line: '#dfe6f0'
            },
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif']
            },
            boxShadow: {
                soft: '0 4px 16px rgba(20, 32, 51, 0.05)',
                panel: '0 18px 50px rgba(20, 32, 51, 0.09)'
            }
        }
    },
    plugins: []
};
