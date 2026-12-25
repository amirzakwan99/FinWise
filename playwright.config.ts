import { defineConfig } from "@playwright/test";
export default defineConfig({
  testDir: "e2e",
  workers: 2,
  use: { baseURL: "http://127.0.0.1:8080" },
  projects: [
    { name: "chromium", use: { browserName: "chromium" } },
    { name: "webkit", use: { browserName: "webkit" } },
  ],
});
