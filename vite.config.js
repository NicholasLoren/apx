import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Fonts are self-hosted from @fontsource packages, so no third-party font
// requests are made. Each typeface is its own entry (resources/css/fonts) and a
// page loads only the ones chosen in Settings → Branding (App\Support\Settings\Fonts).
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 'resources/js/app.js',
                'resources/css/fonts/archivo.css', 'resources/css/fonts/inter.css', 'resources/css/fonts/plex-sans.css',
                'resources/css/fonts/source-sans.css', 'resources/css/fonts/lora.css', 'resources/css/fonts/plex-mono.css',
                'resources/css/fonts/jetbrains-mono.css',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        // Flags stay separate files, fetched only when shown, not inlined into the flag map.
        assetsInlineLimit: (file) => (file.includes('flag-icons') ? false : undefined),
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
