import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        outDir: 'resources/dist',
        emptyOutDir: true,
        lib: {
            entry: 'resources/js/index.js',
            formats: ['es'],
            fileName: () => 'filament-image-annotation.js',
        },
        rollupOptions: {
            output: {
                assetFileNames: (assetInfo) =>
                    assetInfo.name?.endsWith('.css')
                        ? 'filament-image-annotation.css'
                        : '[name][extname]',
            },
        },
    },
});
