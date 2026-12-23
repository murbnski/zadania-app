import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/**/*.blade.php'],
    theme: {
        extend: {
            colors: {
                primary: { DEFAULT: '#99160B', hover: '#7A1209' },
                ink: '#252424',
                muted: '#8D95A1',
                line: '#E8ECEE',
                page: '#F7F8FA',
            },
            borderRadius: { DEFAULT: '8px' },
            boxShadow: { card: '0 5px 19px rgba(0, 0, 0, 0.03)' },
            fontFamily: { sans: ['Lato', ...defaultTheme.fontFamily.sans] },
        },
    },
    plugins: [],
};
