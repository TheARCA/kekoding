import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), 'KEKODING_');
  const target = env.KEKODING_API_TARGET || 'http://127.0.0.1:8000';
  const proxy = { '/api': { target, changeOrigin: true }, '/sanctum': { target, changeOrigin: true } };

  return {
    plugins: [react()],
    server: { host: '127.0.0.1', port: 5173, strictPort: true, proxy },
    preview: { host: '127.0.0.1', proxy },
  };
});
