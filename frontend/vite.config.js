import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      '/UiAttend-rfid-attendance-system/backend': {
        target: 'http://127.0.0.1',
        changeOrigin: true,
      },
    },
  },
});
