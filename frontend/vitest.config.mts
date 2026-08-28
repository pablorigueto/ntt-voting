import react from "@vitejs/plugin-react";
import { fileURLToPath } from "node:url";
import { defineConfig } from "vitest/config";

export default defineConfig({
  plugins: [react()],
  resolve: {
    alias: {
      "@": fileURLToPath(new URL("./src", import.meta.url)),
    },
  },
  test: {
    coverage: {
      reporter: ["text", "html"],
    },
    environment: "jsdom",
    exclude: [
      "tests/e2e/**",
      "tests/full-stack/**",
      "node_modules/**",
      ".next/**",
    ],
    setupFiles: ["./src/test/setup.ts"],
  },
});
