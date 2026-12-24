import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [react()],
    publicDir: false,
    base: '/vendor/pagebuilder/',
    build: {
        outDir: 'public',
        emptyOutDir: true,
        rollupOptions: {
            input: {
                'pagebuilder-editor': 'resources/js/editor/index.tsx',
                'pagebuilder-popups': 'resources/js/popups.js',
                'pagebuilder-public': 'resources/css/public.css',
            },
            output: {
                entryFileNames: (chunk) => {
                    if (chunk.name === 'pagebuilder-editor') {
                        return 'pagebuilder-editor.js';
                    }

                    if (chunk.name === 'pagebuilder-popups') {
                        return 'pagebuilder-popups.js';
                    }

                    return 'pagebuilder-[name].js';
                },
                chunkFileNames: 'pagebuilder-[name].js',
                assetFileNames: (assetInfo) => {
                    const name = assetInfo.names?.[0] ?? '';

                    if (name === 'pagebuilder-public.css') {
                        return 'pagebuilder-public.css';
                    }

                    if (name.endsWith('.css')) {
                        return 'pagebuilder-editor.css';
                    }

                    return 'pagebuilder-[name][extname]';
                },
            },
        },
    },
});
