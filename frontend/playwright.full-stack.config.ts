import { defineConfig, devices } from "@playwright/test";

const drupalUrl = process.env.DRUPAL_E2E_URL ?? "http://127.0.0.1:8080";
const redisUrl = requiredEnvironment("SESSION_REDIS_URL");
const redisNamespace = requiredEnvironment("SESSION_REDIS_NAMESPACE");
const appEnvironment = {
  APP_URL: "http://localhost:3001",
  DRUPAL_INTERNAL_URL: drupalUrl,
  DRUPAL_PUBLIC_URL: drupalUrl,
  NEXT_TELEMETRY_DISABLED: "1",
  NEXT_DIST_DIR: ".next-full-stack",
  OAUTH_CLIENT_ID: "nttdata-next",
  OAUTH_SCOPES:
    "nttdata_voting_api:read nttdata_voting_api:vote nttdata_voting_api:results",
  SESSION_SECRET: "full-stack-only-secret-with-at-least-thirty-two-characters",
  SESSION_REDIS_NAMESPACE: redisNamespace,
  SESSION_REDIS_URL: redisUrl,
  SESSION_STORE_DRIVER: "redis",
  SESSION_TTL_SECONDS: "3600",
};

export default defineConfig({
  expect: { timeout: 10_000 },
  projects: [
    {
      name: "full-stack-chromium",
      use: { ...devices["Desktop Chrome"], viewport: { height: 900, width: 1440 } },
    },
  ],
  reporter: [["list"], ["html", { open: "never" }]],
  retries: process.env.CI ? 1 : 0,
  testDir: "./tests/full-stack",
  // A real Drupal install, RSA OAuth flow, two votes, reloads, Axe, and logout
  // share this budget. Individual assertions remain bounded by expect.timeout.
  timeout: 180_000,
  use: {
    baseURL: "http://localhost:3001",
    screenshot: "only-on-failure",
    trace: "retain-on-failure",
  },
  webServer: {
    command: "node tests/e2e/start-next.mjs",
    env: appEnvironment,
    reuseExistingServer: false,
    timeout: 90_000,
    url: "http://localhost:3001/login",
  },
  workers: 1,
});

function requiredEnvironment(name: string): string {
  const value = process.env[name]?.trim();
  if (!value) {
    throw new Error(`${name} must be provided by the isolated Playwright runner.`);
  }

  return value;
}
