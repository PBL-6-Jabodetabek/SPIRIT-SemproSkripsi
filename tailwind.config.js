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
            gridTemplateColumns: {
                'rubrik-sempro': '2.5rem minmax(0, 1fr) 10rem 2.5rem',
                'rubrik-skripsi': '2.5rem minmax(0, 1fr) minmax(0, 1fr) 7rem 7rem 2.5rem',
            },
            colors: {
                primary: {
                    DEFAULT: '#6D28D9', // Aksi utama
                    hover: '#5B21B6',   // Hover state
                    light: '#C485FD',   // Ring / Focus state
                    ring: '#C485FD',    // Focus Ring (PRD)
                },
                primaryhover: '#5B21B6',
                secondary: {
                    DEFAULT: '#F59E0B',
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