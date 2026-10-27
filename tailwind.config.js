/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        "./views/**/*.php",
        "./controllers/**/*.php",
        "./index.php"
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'sans-serif'],
            },
            colors: {
                primary: {
                    DEFAULT: '#6D28D9', // Aksi utama
                    hover: '#AB5CF6',   // Hover state
                    light: '#C485FD',   // Ring / Focus state
                    ring: '#C485FD',    // Focus Ring (PRD)
                },
                secondary: {
                    DEFAULT: '#EAB308',
                    light: '#FDE68A',
                },
                bg: '#F3F5FF',        // Background canvas
                surface: '#FFFFFF',   // Background card
                neutral: {
                    black: '#000000',
                    dark: '#1F2937',    // Teks utama
                    muted: '#9CA3AF',   // Teks redup (PRD)
                    light: '#FFFFEB',
                },
                semantic: {
                    success: '#059669', // Disetujui
                    warning: '#FFB074', // Menunggu
                    danger: '#DD0000',  // Ditolak
                }
            },
        },
    },
    plugins: [],
}