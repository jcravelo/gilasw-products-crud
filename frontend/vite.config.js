import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";

export default defineConfig({
  plugins: [vue()],
  server: {
    host: true,
    hmr: {
      host: "localhost",
    },
    // Poll for file changes: bind-mounted host files (Docker on Windows/macOS)
    // don't reliably emit inotify events, so HMR misses edits without this.
    watch: {
      usePolling: true,
    },
    proxy: {
      "/api": {
        target: process.env.API_TARGET || "http://localhost:8001",
        changeOrigin: true,
      },
    },
  },
});
