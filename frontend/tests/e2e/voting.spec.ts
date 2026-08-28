import AxeBuilder from "@axe-core/playwright";
import { expect, test } from "@playwright/test";

test.beforeEach(async ({ request }) => {
  await request.post("http://127.0.0.1:4400/__reset");
});

test("login, abertura e voto mostram feedback durante operações demoradas", async ({ page }) => {
  const questionPath = "/questions/11111111-1111-4111-8111-111111111111";
  let releaseQuestion: (() => void) | undefined;
  const questionCanContinue = new Promise<void>((resolve) => {
    releaseQuestion = resolve;
  });
  let markQuestionRequestStarted: (() => void) | undefined;
  const questionRequestStarted = new Promise<void>((resolve) => {
    markQuestionRequestStarted = resolve;
  });
  await page.route(`**${questionPath}**`, async (route) => {
    markQuestionRequestStarted?.();
    await questionCanContinue;
    await route.continue();
  });

  let releaseLogin: (() => void) | undefined;
  const loginCanContinue = new Promise<void>((resolve) => {
    releaseLogin = resolve;
  });
  await page.route("**/api/auth/login**", async (route) => {
    await loginCanContinue;
    await route.continue();
  });

  await page.goto("/login");
  const loginFeedbackVisible = page.waitForFunction(() => {
    const status = document.querySelector(
      '[role="status"][aria-label="Conectando com segurança"]',
    );

    return status?.textContent?.includes("direcionado ao Drupal") === true;
  });
  await page.getByRole("link", { name: /Continuar para o Drupal/ }).evaluate(
    (link: HTMLAnchorElement) => link.click(),
  );
  await loginFeedbackVisible;

  releaseLogin?.();
  await expect(page).toHaveURL(/\/questions$/);
  await page.unroute("**/api/auth/login**");

  const accessQuestion = page.getByRole("link", { name: /Acessar votação/ }).first();
  await expect(accessQuestion).toHaveAttribute("href", questionPath);
  const questionFeedbackVisible = page.waitForFunction(() => {
    const status = document.querySelector(
      '[role="status"][aria-label="Abrindo a votação"]',
    );

    return status !== null;
  });
  await accessQuestion.evaluate((link: HTMLAnchorElement) => link.click());
  await Promise.all([questionFeedbackVisible, questionRequestStarted]);

  const questionStatus = page.getByRole("status", { name: "Abrindo a votação" });
  await expect(questionStatus).toBeVisible();
  await expect(questionStatus).toBeFocused();
  await expect
    .poll(() =>
      questionStatus.evaluate((element) => {
        const bounds = element.getBoundingClientRect();
        return {
          bottom: Math.round(bounds.bottom),
          left: Math.round(bounds.left),
          right: Math.round(bounds.right),
          top: Math.round(bounds.top),
        };
      }),
    )
    .toEqual({
      bottom: await page.evaluate(() => window.innerHeight),
      left: 0,
      right: await page.evaluate(() => window.innerWidth),
      top: 0,
    });
  expect((await new AxeBuilder({ page }).analyze()).violations).toEqual([]);

  releaseQuestion?.();
  await expect(page).toHaveURL(new RegExp(`${questionPath}$`));
  await page.unroute(`**${questionPath}**`);

  const option = page.getByRole("radio", { name: /Automação/ });
  await option.focus();
  await page.keyboard.press("Space");
  await expect(option).toBeChecked();

  let releaseVote: (() => void) | undefined;
  const voteCanContinue = new Promise<void>((resolve) => {
    releaseVote = resolve;
  });
  await page.route("**/api/v1/questions/*/votes", async (route) => {
    await voteCanContinue;
    await route.continue();
  });

  await page.getByRole("button", { name: "Confirmar voto" }).evaluate(
    (button: HTMLButtonElement) => button.click(),
  );
  const voteStatus = page.getByRole("status", { name: "Registrando seu voto" });
  await expect(voteStatus).toBeVisible();
  await expect(voteStatus).toBeFocused();
  await expect(voteStatus).toContainText("apenas um voto");
  const pendingVoteButton = page.locator(
    'form[aria-label="Formulário de votação"] button[type="submit"]',
  );
  await expect(pendingVoteButton).toBeDisabled();
  await expect(pendingVoteButton).toContainText("Registrando…");
  expect((await new AxeBuilder({ page }).analyze()).violations).toEqual([]);

  releaseVote?.();
  await expect(page.getByText("Obrigado por participar")).toBeVisible();
});

test("login, listagem, voto e resultado mantêm tokens fora do navegador", async ({ context, page }) => {
  const cspErrors: string[] = [];
  page.on("console", (message) => {
    if (message.type() === "error" && /content security policy|refused to apply inline style/i.test(message.text())) {
      cspErrors.push(message.text());
    }
  });

  await page.goto("/questions");
  await expect(page).toHaveURL(/\/login\?returnTo=/);
  await page.getByRole("link", { name: /Continuar para o Drupal/ }).click();

  await expect(page).toHaveURL(/\/questions$/);
  await expect(page.getByRole("heading", { level: 1, name: "Votações disponíveis" })).toBeVisible();
  await expect(page.getByRole("article")).toHaveCount(3);

  const browserStorage = await page.evaluate(() => ({
    local: Object.keys(localStorage),
    session: Object.keys(sessionStorage),
  }));
  expect(browserStorage).toEqual({ local: [], session: [] });

  const sessionCookie = (await context.cookies()).find(
    (cookie) => cookie.name === "__Host-nttdata-session",
  );
  expect(sessionCookie).toMatchObject({ httpOnly: true, sameSite: "Lax", secure: true });

  await page.getByRole("link", { name: /Acessar votação/ }).first().click();
  await expect(page.getByRole("heading", { level: 1 })).toContainText("Qual iniciativa");
  const optionImage = page.getByRole("img", {
    name: "Formas azuis representando automação",
  });
  await expect(optionImage).toBeVisible();
  await expect
    .poll(() =>
      optionImage.evaluate(
        (image: HTMLImageElement) => image.complete && image.naturalWidth > 0,
      ),
    )
    .toBe(true);
  const option = page.getByRole("radio", { name: /Automação/ });
  await option.focus();
  await page.keyboard.press("Space");
  await expect(option).toBeChecked();
  const voteResponsePromise = page.waitForResponse(
    (response) => response.request().method() === "POST" && response.url().endsWith("/votes"),
  );
  await page.getByRole("button", { name: "Confirmar voto" }).dblclick();
  const voteResponse = await voteResponsePromise;

  expect(voteResponse.status()).toBe(201);
  expect(voteResponse.headers()["x-request-id"]).toMatch(/^[0-9a-f-]{36}$/);

  await expect(page.getByText("Obrigado por participar")).toBeVisible();
  await expect(page.getByText("1", { exact: true })).toBeVisible();
  await expect(page.getByRole("progressbar", { name: /Automação: 1 voto, 100%/ })).toBeVisible();

  await page.reload();
  await expect(page.getByText("Obrigado por participar")).toBeVisible();
  const selectedResult = page.getByRole("progressbar", { name: /Automação: 1 voto, 100%/ });
  await expect(selectedResult).toHaveAttribute("max", "100");
  await expect(selectedResult).toHaveAttribute("value", "100");
  await expect(page.getByRole("button", { name: "Confirmar voto" })).toHaveCount(0);
  expect(cspErrors).toEqual([]);

  const accessibility = await new AxeBuilder({ page }).analyze();
  expect(accessibility.violations).toEqual([]);
});

test("voto com resultado oculto permanece confirmado após recarregar", async ({ page }) => {
  await page.goto("/questions");
  await page.getByRole("link", { name: /Continuar para o Drupal/ }).click();

  const question = page.getByRole("article").filter({
    hasText: "Qual melhoria deve ser priorizada sem exibir resultados?",
  });
  await question.getByRole("link", { name: "Acessar votação" }).click();
  const option = page.getByRole("radio", { name: /Melhorar observabilidade/ });
  await option.focus();
  await page.keyboard.press("Space");
  await expect(option).toBeChecked();
  await page.getByRole("button", { name: "Confirmar voto" }).click();
  await expect(page.getByText("Obrigado por participar")).toBeVisible();

  await page.reload();
  await expect(page.getByText("Obrigado por participar")).toBeVisible();
  await expect(page.getByRole("button", { name: "Confirmar voto" })).toHaveCount(0);
  await expect(page.getByRole("progressbar")).toHaveCount(0);
});

test("erro da API é traduzido e permite nova tentativa", async ({ page }) => {
  await page.goto("/login");
  await page.getByRole("link", { name: /Continuar para o Drupal/ }).click();
  await page.getByRole("link", { name: /Acessar votação/ }).nth(1).click();
  await page.getByText("Enviar voto", { exact: true }).click();
  await page.getByRole("button", { name: "Confirmar voto" }).click();

  await expect(page.getByRole("alert").filter({ hasText: "Muitas tentativas" })).toBeVisible();
  await expect(page.getByRole("button", { name: "Confirmar voto" })).toBeEnabled();
});
