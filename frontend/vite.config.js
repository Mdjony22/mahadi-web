import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

const backendUrl = process.env.VITE_BACKEND_URL || 'http://127.0.0.1:8000'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  build: {
    outDir: '../public',
    emptyOutDir: false,
    manifest: true,
  },
  css: {
    postcss: {
      plugins: []
    }
  },
  server: {
    port: 3000,
    host: true,
    allowedHosts: ['mjml.eu.cc', '.eu.cc', 'localhost', '127.0.0.1'],
    proxy: {
      '/api': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/csrf-token': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/uploads': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/images': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/storage': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/profile': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/withdraw/agent-request': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/games': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/banner': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/9wicket/api': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/admin': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/agent': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/referral': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/clear': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
      '/affiliate': {
        target: backendUrl,
        changeOrigin: true,
        secure: false,
      },
    },
  },
})
