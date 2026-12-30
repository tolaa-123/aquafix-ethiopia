/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,ts,jsx,tsx}'],
  theme: {
    extend: {
      colors: {
        aqua: {
          50: '#eff8f4',
          100: '#e3efe9',
          500: '#268568',
          600: '#186349',
          700: '#144d3c',
          900: '#113f30',
        },
      },
      boxShadow: {
        soft: '0 12px 32px rgba(20, 55, 43, 0.07)',
      },
    },
  },
  plugins: [],
}