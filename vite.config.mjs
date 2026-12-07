import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    // Los componentes se importan sin extension (como con webpack).
    resolve: { extensions: ['.mjs', '.js', '.ts', '.json', '.vue'] },
    plugins: [
        laravel({ input: ['resources/js/app.js'], refresh: false }),
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
    ],
});
