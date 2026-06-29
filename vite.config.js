import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
const dirname = typeof __dirname !== 'undefined' ? __dirname : path.dirname(fileURLToPath(import.meta.url));

export default defineConfig({
  plugins: [laravel({
    input: 'resources/js/app.js',
    refresh: true
  }), vue({
    template: {
      transformAssetUrls: {
        base: null,
        includeAbsolute: false
      }
    }
  })],
  server: {
    cors: true,
    origin: 'http://localhost:5173',
    allowedHosts: ['app', 'vite', 'localhost'],
    hmr: {
      host: 'localhost',
      protocol: 'ws',
    },
    proxy: {
      '/api': process.env.APP_URL || 'http://localhost:8000',
      '/sanctum': process.env.APP_URL || 'http://localhost:8000',
      '/login': process.env.APP_URL || 'http://localhost:8000',
      '/logout': process.env.APP_URL || 'http://localhost:8000',
      '/register': process.env.APP_URL || 'http://localhost:8000',
      '/password': process.env.APP_URL || 'http://localhost:8000',
      '/email': process.env.APP_URL || 'http://localhost:8000'
    }
  },
  resolve: {
    alias: {
      '@': path.resolve(dirname, 'resources/js')
    }
  }
});