import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";

export default defineConfig({
  plugins: [vue()],
  server: {
    hmr: {
      host: "localhost",
    },
    proxy: {
      "/api": {
        target: process.env.API_TARGET || "http://localhost:8001",
        changeOrigin: true,
      },
    },
  },
});
