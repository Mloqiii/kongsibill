import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
// While developing, Vite forwards /api and /auth to the Laravel container.
// The browser sees ONE address (localhost:5173), so cookies and login just work.
export default defineConfig({
  plugins: [vue()],
  server: {
    port: 5173,
    proxy: {
      '/api': 'http://127.0.0.1:8000',
      '/auth': 'http://127.0.0.1:8000',
    },
  },
})
