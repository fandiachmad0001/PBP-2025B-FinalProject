/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './*.php',
    './pelanggan/**/*.php',
    './item/**/*.php',
    './admin/**/*.php',
    './src/**/*.css',
  ],
  // Preflight dimatikan: reset Tailwind tidak boleh menimpa Bootstrap yang sudah dipakai.
  corePlugins: {
    preflight: false,
    container: false,
  },
  theme: {
    extend: {
      colors: {
        ampnavy: {
          950: '#071021',
          900: '#0b1830',
          800: '#112447',
          700: '#193463',
          600: '#244785',
        },
        ampcyan: '#00c0ff',
        ampelectric: '#0047ff',
        ampgold: '#f59e0b',
      },
      animation: {
        'fade-up': 'amp-fade-up 0.5s cubic-bezier(0.22, 1, 0.36, 1) backwards',
        kenburns: 'amp-kenburns 5s ease-in-out infinite alternate',
        'pulse-glow': 'amp-pulse-glow 2.4s ease-in-out infinite',
        'bubble-rise': 'amp-bubble-rise 14s linear infinite',
      },
      keyframes: {
        'amp-fade-up': {
          from: { opacity: '0', transform: 'translateY(14px)' },
          to: { opacity: '1', transform: 'none' },
        },
        'amp-kenburns': {
          from: { transform: 'scale(1)' },
          to: { transform: 'scale(1.06)' },
        },
        'amp-pulse-glow': {
          '0%, 100%': { opacity: '0.55' },
          '50%': { opacity: '1' },
        },
        'amp-bubble-rise': {
          from: { transform: 'translate3d(0, 0, 0)' },
          to: { transform: 'translate3d(0, -120px, 0)' },
        },
      },
    },
  },
  plugins: [],
};
