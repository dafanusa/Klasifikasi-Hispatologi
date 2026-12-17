import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { readFileSync, readdirSync } from 'node:fs';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
        {
            name: 'research-figures',
            apply: 'build',
            generateBundle() {
                // Serve the unmodified PNGs as static assets during presentations.
                for (const file of readdirSync('../figures').filter(name => name.endsWith('.png'))) {
                    this.emitFile({
                        type: 'asset',
                        fileName: 'figures/' + file,
                        source: readFileSync('../figures/' + file),
                    });
                }
            },
        },
    ],
});
