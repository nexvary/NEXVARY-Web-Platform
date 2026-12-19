import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
  plugins: [
    laravel({
      input: [
        'resources/css/app.css',
        'resources/js/app.tsx',
        'resources/css/public.css',
        'resources/css/corporate.css',
        'resources/js/public.ts',
      ],
      refresh: true,
    }),
    react(),
    tailwindcss(),
  ],
  build: { sourcemap: false, license: { fileName: 'third-party-licenses.txt' } },
});
