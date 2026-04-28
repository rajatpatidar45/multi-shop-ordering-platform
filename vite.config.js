import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import react from "@vitejs/plugin-react";

export default defineConfig({
  plugins: [
    laravel({
      input: [
        "resources/sass/app.scss",
        "resources/css/app.css",
        "resources/js/app.js",
        "resources/js/index.tsx",
      ],
      refresh: true,
    }),
    react(),
  ],
  server: {
    watch: {
      ignored: [
        "**/vendor/**",
        "**/storage/**",
        "**/bootstrap/cache/**",
        "**/public/storage/**",
      ],
      followSymlinks: false,
    },
  },
  build: {
    sourcemap: process.env.NODE_ENV !== "production",
  },
});
