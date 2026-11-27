import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'
import path from 'node:path'

/**
 * One self-contained IIFE, the way Nova loads a package's assets (a plain <script>). Vue and Nova's own modules are
 * Nova's globals, not bundled: the same build runs in Nova 4 and Nova 5 (both are Vue 3).
 */
export default defineConfig({
    plugins: [vue()],
    define: { 'process.env.NODE_ENV': '"production"' },
    build: {
        outDir: 'dist',
        emptyOutDir: true,
        minify: true,
        sourcemap: false,
        cssCodeSplit: false,
        lib: {
            entry: path.resolve(import.meta.dirname, 'resources/js/field.js'),
            name: 'AssetFeedNovaAiDetector',
            fileName: () => 'js/field.js',
            formats: ['iife'],
        },
        rollupOptions: {
            external: ['vue', 'laravel-nova', 'laravel-nova-ui', 'laravel-nova-util'],
            output: {
                globals: { vue: 'Vue', 'laravel-nova': 'LaravelNova', 'laravel-nova-ui': 'LaravelNovaUi', 'laravel-nova-util': 'LaravelNovaUtil' },
                assetFileNames: (info) => (info.names?.some((name) => name.endsWith('.css')) || info.name?.endsWith('.css') ? 'css/field.css' : 'assets/[name][extname]'),
            },
        },
    },
})
