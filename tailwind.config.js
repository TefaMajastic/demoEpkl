import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: {
                    DEFAULT: '#038DD0', // Tombol Kirim
                    download: '#575EFB', // Tombol Download
                    panel: '#3365E3', // Panel Panduan
                    panelBtn: '#E6F5FC', // Tombol Download Panel
                    panelText: '#039BE5', // Teks Download Panel
                },
                success: {
                    DEFAULT: '#00D418', // Stepper Aktif & Check
                },
                danger: {
                    DEFAULT: '#FF0000', // Alert Ditolak & Trash
                },
                table: {
                    header: '#02557E', // Header Tabel Riwayat
                },
                background: {
                    DEFAULT: '#F3F4F6', // Latar Belakang Layar
                }
            },
            boxShadow: {
                'card': '0px 0px 8px 2px rgba(0, 0, 0, 0.10)',
            },
            borderRadius: {
                'xl': '12px',
            }
        },
    },

    plugins: [forms],
};
