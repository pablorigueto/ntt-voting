import AxeBuilder from "@axe-core/playwright";
import { expect, test, type Page } from "@playwright/test";

const drupalUrl = process.env.DRUPAL_E2E_URL ?? "http://127.0.0.1:8080";
const voterPassword = "E2eVoter!2026";

test("Drupal OAuth, API and Next complete one real vote", async ({ context, page }) => {
  const oauthLoginRequests: string[] = [];
  page.on("request", (request) => {
    if (isOAuthLoginRequest(request.url())) {
      oauthLoginRequests.push(request.url());
    }
  });

  const voterName = await createFreshVoter(page);
  await context.clearCookies();

  const initialResponse = await page.goto("/questions");
  expect(initialResponse?.headers()["content-security-policy"]).toContain("'nonce-");
  expect(initialResponse?.headers()["content-security-policy"]).toContain("'strict-dynamic'");
  expect(initialResponse?.headers()["content-security-policy"]).not.toContain(
    "script-src 'self' 'unsafe-inline'",
  );
  await expect(page).toHaveURL(/\/login\?returnTo=/);

  await page.getByRole("link", { name: /Continuar para o Drupal/ }).click();
  await page.locator('input[name="name"]').fill(voterName);
  await page.locator('input[name="pass"]').fill(voterPassword);
  await page.getByRole("button", { name: "Log in" }).click();
  if (!page.url().startsWith("http://localhost:3001/")) {
    await page.getByRole("button", { name: "Allow" }).click();
  }

  await expect(page).toHaveURL(/\/questions$/);
  expect(oauthLoginRequests).toHaveLength(1);
  const [oauthLoginRequest] = oauthLoginRequests;
  if (!oauthLoginRequest) {
    throw new Error("The OAuth login navigation was not captured.");
  }
  expect(new URL(oauthLoginRequest).searchParams.has("_rsc")).toBe(false);
  await expect(page.getByRole("heading", { level: 1, name: "Votações disponíveis" })).toBeVisible();
  await expect(
    page.getByRole("article").filter({ hasText: "Qual tecnologia" }),
  ).toBeVisible();
  await expect(
    page.getByRole("article").filter({ hasText: "Qual qualidade arquitetural" }),
  ).toBeVisible();

  const browserStorage = await page.evaluate(() => ({
    local: Object.keys(localStorage),
    session: Object.keys(sessionStorage),
  }));
  expect(browserStorage).toEqual({ local: [], session: [] });
  const sessionCookie = (await context.cookies()).find(
    (cookie) => cookie.name === "__Host-nttdata-session",
  );
  expect(sessionCookie).toMatchObject({ httpOnly: true, sameSite: "Lax", secure: true });

  const question = page.getByRole("article").filter({ hasText: "Qual tecnologia" });
  await question.getByRole("link", { name: "Acessar votação" }).click();
  const optionImage = page.getByRole("img", {
    name: "Cartoes de conteudo conectados em uma plataforma digital.",
  });
  await expect(optionImage).toBeVisible();
  await expect
    .poll(() =>
      optionImage.evaluate(
        (image: HTMLImageElement) => image.complete && image.naturalWidth > 0,
      ),
    )
    .toBe(true);
  const option = page.getByRole("radio", { name: /Drupal 11/ });
  await option.focus();
  await page.keyboard.press("Space");
  await expect(option).toBeChecked();
  const voteResponsePromise = page.waitForResponse(
    (response) => response.request().method() === "POST" && response.url().endsWith("/votes"),
  );
  await page.getByRole("button", { name: "Confirmar voto" }).click();
  const voteResponse = await voteResponsePromise;

  expect(voteResponse.status()).toBe(201);
  expect(voteResponse.headers()["x-request-id"]).toMatch(/^[0-9a-f-]{36}$/);
  await expect(page.getByText("Obrigado por participar")).toBeVisible();
  await expect(
    page.getByRole("progressbar", { name: /Drupal 11: \d+ votos?,/ }),
  ).toBeVisible();

  await page.reload();
  await expect(page.getByText("Obrigado por participar")).toBeVisible();
  await expect(
    page.getByRole("progressbar", { name: /Drupal 11: \d+ votos?,/ }),
  ).toHaveAttribute("max", "100");
  await expect(page.getByRole("button", { name: "Confirmar voto" })).toHaveCount(0);

  await page.goto("/questions");
  const hiddenQuestion = page.getByRole("article").filter({
    hasText: "Qual qualidade arquitetural",
  });
  await hiddenQuestion.getByRole("link", { name: "Acessar votação" }).click();
  const hiddenOption = page.getByRole("radio").first();
  await hiddenOption.focus();
  await page.keyboard.press("Space");
  await expect(hiddenOption).toBeChecked();
  await page.getByRole("button", { name: "Confirmar voto" }).click();
  await expect(page.getByText("Obrigado por participar")).toBeVisible();

  await page.reload();
  await expect(page.getByText("Obrigado por participar")).toBeVisible();
  await expect(page.getByRole("button", { name: "Confirmar voto" })).toHaveCount(0);
  await expect(page.getByRole("progressbar")).toHaveCount(0);

  const accessibility = await new AxeBuilder({ page }).analyze();
  expect(accessibility.violations).toEqual([]);

  await page.getByRole("button", { name: "Sair" }).click();
  await expect(page).toHaveURL(/\/oauth\/nttdata\/logout(?:\?|$)/);
  expect(new URL(page.url()).pathname).toBe("/oauth/nttdata/logout");
  await expect(
    page.getByRole("heading", { name: "Are you sure you want to log out?" }),
  ).toBeVisible();

  const logoutResponsePromise = page.waitForResponse(
    (response) =>
      response.request().method() === "POST" &&
      new URL(response.url()).pathname === "/oauth/nttdata/logout",
  );
  await page.getByRole("button", { name: "Log out" }).click();
  const logoutResponse = await logoutResponsePromise;

  expect(logoutResponse.status()).toBe(303);
  await expect(page).toHaveURL("http://localhost:3001/login");
  expect(
    (await context.cookies()).find(
      (cookie) => cookie.name === "__Host-nttdata-session",
    ),
  ).toBeUndefined();
});

function isOAuthLoginRequest(url: string): boolean {
  return new URL(url).pathname === "/api/auth/login";
}

async function createFreshVoter(page: Page): Promise<string> {
  const voterName = `e2e_voter_${Date.now()}`;
  await page.goto(`${drupalUrl}/user/login`);
  await page.locator('input[name="name"]').fill("admin");
  await page.locator('input[name="pass"]').fill("AdminDemo!2026");
  await page.getByRole("button", { name: "Log in" }).click();
  await expect(page.getByRole("link", { name: "Log out" }).first()).toBeVisible();

  await page.goto(`${drupalUrl}/admin/people/create`);
  await page.locator('input[name="name"]').fill(voterName);
  await page.locator('input[name="mail"]').fill(`${voterName}@example.test`);
  await page.locator('input[name="pass[pass1]"]').fill(voterPassword);
  await page.locator('input[name="pass[pass2]"]').fill(voterPassword);
  await page.getByRole("button", { name: "Create new account" }).click();
  await expect(page.getByText(`Created a new user account for ${voterName}.`)).toBeVisible();

  return voterName;
}
