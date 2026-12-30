import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { fileURLToPath } from 'node:url'
import { VitePWA } from 'vite-plugin-pwa'
import { defineConfig } from 'vitest/config'

export default defineConfig({
  plugins: [
    react(),
    tailwindcss(),
    VitePWA({
      // « prompt » laisse AutoUpdate choisir le moment ; l'utilisateur ne voit aucune question.
      registerType: 'prompt',
      includeAssets: ['favicon.svg'],
      manifest: {
        name: 'Chine Express RDC',
        short_name: 'Chine Express',
        description: 'Importez plus facilement de la Chine en RDC',
        lang: 'fr',
        start_url: '/',
        display: 'standalone',
        theme_color: '#142d50',
        background_color: '#ffffff',
        icons: [
          { src: '/icon-192.png', sizes: '192x192', type: 'image/png' },
          { src: '/icon-512.png', sizes: '512x512', type: 'image/png' },
          { src: '/icon-maskable-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
        ],
      },
      workbox: {
        globPatterns: ['**/*.{js,css,html,svg,png,woff2}'],
        // Alphabets inutiles en français : non préchargés pour économiser les données mobiles.
        // L'administration non plus : un client de la boutique ne la télécharge jamais.
        globIgnores: ['**/*-{cyrillic,cyrillic-ext,greek,greek-ext,vietnamese,extra,latin-ext}-*.woff2', '**/workspacePages-*.js'],
        // Les réponses de l'API ne sont jamais mises en cache : prix, devis et
        // paiements ne doivent pas rester sur un appareil partagé.
        navigateFallbackDenylist: [/^\/(api|media)\//, /^\/(sitemap\.xml|robots\.txt)$/],
      },
    }),
  ],
  resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
  server: {
    port: 5173,
    proxy: Object.fromEntries(
      ['/api', '/media', '/sitemap.xml'].map((path) => [path, { target: process.env.API_TARGET ?? 'http://localhost:8080', changeOrigin: true }]),
    ),
  },
  test: { environment: 'jsdom', setupFiles: ['./tests/setup.ts'] },
})
