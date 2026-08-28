import { defineConfig, devices } from "@playwright/test";

const redisUrl = requiredEnvironment("SESSION_REDIS_URL");
const redisNamespace = requiredEnvironment("SESSION_REDIS_NAMESPACE");

const appEnvironment = {
  APP_URL: "http://localhost:3001",
  DRUPAL_INTERNAL_URL: "http://127.0.0.1:4400",
  DRUPAL_PUBLIC_URL: "http://127.0.0.1:4400",
  NEXT_TELEMETRY_DISABLED: "1",
  NEXT_DIST_DIR: ".next-e2e",
  OAUTH_CLIENT_ID: "nttdata-next",
  OAUTH_SCOPES:
    "nttdata_voting_api:read nttdata_voting_api:vote nttdata_voting_api:results",
  SESSION_SECRET: "playwright-only-secret-with-at-least-thirty-two-characters",
  SESSION_REDIS_NAMESPACE: redisNamespace,
  SESSION_REDIS_URL: redisUrl,
  SESSION_STORE_DRIVER: "redis",
  SESSION_TTL_SECONDS: "3600",
};

export default defineConfig({
  expect: { timeout: 8_000 },
  fullyParallel: false,
  projects: [
    {
      name: "desktop-chromium",
      use: { ...devices["Desktop Chrome"], viewport: { height: 900, width: 1440 } },
    },
    {
      name: "mobile-chromium",
      use: { ...devices["Pixel 7"] },
    },
  ],
  reporter: [["list"], ["html", { open: "never" }]],
  retries: process.env.CI ? 2 : 0,
  testDir: "./tests/e2e",
  use: {
    baseURL: "http://localhost:3001",
    screenshot: "only-on-failure",
    trace: "retain-on-failure",
  },
  webServer: [
    {
      command: "node tests/e2e/mock-drupal.mjs",
      reuseExistingServer: false,
      timeout: 30_000,
      url: "http://127.0.0.1:4400/health",
    },
    {
      command: "node tests/e2e/start-next.mjs",
      env: appEnvironment,
      reuseExistingServer: false,
      timeout: 60_000,
      url: "http://localhost:3001/login",
    },
  ],
  workers: 1,
});

function requiredEnvironment(name: string): string {
  const value = process.env[name]?.trim();
  if (!value) {
    throw new Error(`${name} must be provided by the isolated Playwright runner.`);
  }

  return value;
}
