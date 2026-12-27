import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'path'

export default defineConfig({
  base: './',
  plugins: [vue()],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    hmr: {
      port: 5173,
    },
    proxy: {
      // Laravel expone sus rutas de api.php bajo /api/... (prefijo por
      // defecto, as�� que se reenv��a tal cual, sin reescribir.
      '/api': {
        target: 'http://nginx:80',
        changeOrigin: true,
      },
      // Radio en vivo: Icecast2 (servicio `icecast` de docker-compose).
      '/icecast': {
        target: 'http://icecast:8000',
        changeOrigin: true,
        rewrite: (path) => path.replace(/^\/icecast/, ''),
        // Icecast 2.4 corta la conexi��n si las cabeceras superan ~4 KB, y en
        // localhost el navegador env��a tambiǸn las cookies de Laravel y del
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
