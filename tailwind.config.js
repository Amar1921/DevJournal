/** @type {import('tailwindcss').Config} */
import typography from '@tailwindcss/typography'
export default {
    content: [
        "./assets/**/*.{js,jsx,ts,tsx}",
        "./templates/**/*.{html,twig}",
    ],
    darkMode: 'class',
    theme: {
        extend: {},
    },
    plugins: [
        typography({
            modifiers: ['sm', 'lg', 'red'],
        }),
    ],
}
