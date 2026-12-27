import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'path'

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5174,
    hmr: {
      host: 'localhost',
      port: 5174,
    },
    proxy: {
      // Laravel expone sus rutas de api.php bajo /api/... (prefijo por
      // defecto de Laravel), así que se reenvía tal cual, sin reescribir.
      '/api': {
        target: 'http://nginx:80',
        changeOrigin: true,
      },
      // Radio en vivo: Icecast2 (servicio `icecast` de docker-compose), para
      // escuchar la emisora desde el panel.
      '/icecast': {
        target: 'http://icecast:8000',
        changeOrigin: true,
        rewrite: (path) => path.replace(/^\/icecast/, ''),
        // Icecast 2.4 corta la conexión si las cabeceras superan ~4 KB, y en
        // localhost el navegador envía también las cookies de Laravel y del
        // panel (las cookies no distinguen puertos). Icecast no las usa.
        configure: (proxy) => {
          proxy.on('proxyReq', (proxyReq) => proxyReq.removeHeader('cookie'))
        },
      },
    },
  },
  build: {
    outDir: 'dist',
    sourcemap: false,
    rollupOptions: {
      output: {
        manualChunks: {
          'vue-vendor': ['vue', 'vue-router', 'pinia'],
        },
      },
    },
  },
})
