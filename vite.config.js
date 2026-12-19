import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";

export default defineConfig({
    plugins: [
        laravel({
            input: "resources/js/app.js",
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    server: {
        host: "0.0.0.0", // Mengizinkan akses dari luar container
        port: 5173,
        hmr: {
            host: "localhost", // Memastikan Hot Module Replacement bekerja di browser Anda
        },
    },
});
