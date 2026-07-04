import { defineConfig } from "vite";
import symfonyPlugin from "vite-plugin-symfony";
import tailwindcss from "@tailwindcss/vite";
import react from "@vitejs/plugin-react";

export default defineConfig({
    plugins: [
        react(),
        symfonyPlugin(),
        tailwindcss({
            config: './tailwind.config.js', // Spécifier le chemin de la config
        }),
    ],
    build: {
        // Activer le minification CSS
        cssMinify: true,
        // Générer le manifest pour Symfony
        manifest: true,
        rollupOptions: {
            input: {
                app: "./assets/app.js",
                admin: "./assets/admin/index.jsx",
            },
            output: {
                entryFileNames: 'assets/[name].[hash].js',
                chunkFileNames: 'assets/[name].[hash].js',
                assetFileNames: 'assets/[name].[hash].[ext]',
            }
        },
        outDir: 'public/build',
    },
    server: {
        origin: 'http://localhost:5173',
        cors: true,
    },
    resolve: {
        alias: {
            '@': __dirname + '/assets'
        },
    },
});
