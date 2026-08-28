// @vitest-environment node

import { readFile } from "node:fs/promises";
import { resolve } from "node:path";

import { describe, expect, it } from "vitest";

describe("browser token boundary", () => {
  it("keeps OAuth tokens out of browser storage and public environment variables", async () => {
    const sourceFiles = [
      "src/components/vote-form.tsx",
      "src/app/api/auth/callback/drupal/route.ts",
      ".env.example",
    ];
    const source = (
      await Promise.all(sourceFiles.map((file) => readFile(resolve(file), "utf8")))
    ).join("\n");

    expect(source).not.toMatch(/localStorage|sessionStorage/);
    expect(source).not.toMatch(/NEXT_PUBLIC_.*TOKEN/i);
  });

  it("configures the session cookie with every required protection", async () => {
    const source = await readFile(resolve("src/lib/auth/cookies.ts"), "utf8");

    expect(source).toContain("httpOnly: true");
    expect(source).toContain("secure: true");
    expect(source).toContain('sameSite: "lax"');
    expect(source).toContain("__Host-nttdata-session");
  });

  it("starts OAuth with one document navigation instead of a prefetchable Link", async () => {
    const pageSource = await readFile(resolve("src/app/login/page.tsx"), "utf8");
    const actionSource = await readFile(
      resolve("src/components/auth-actions.tsx"),
      "utf8",
    );

    expect(pageSource).toContain("<AuthRedirectLink");
    expect(pageSource).toMatch(/href=\{`\/api\/auth\/login/);
    expect(actionSource).toMatch(/<a[\s\S]*href=\{href\}/);
    expect(actionSource).not.toContain('from "next/link"');
  });

  it("authenticates BFF requests before consuming their bodies", async () => {
    const source = await readFile(
      resolve("src/app/api/v1/questions/[uuid]/votes/route.ts"),
      "utf8",
    );

    expect(source.indexOf("decodeSessionCookie(")).toBeLessThan(
      source.indexOf("readJsonObject(request)"),
    );
  });

  it("uses request nonces instead of unsafe inline scripts", async () => {
    const source = await readFile(resolve("src/proxy.ts"), "utf8");
    const config = await readFile(resolve("next.config.ts"), "utf8");

    expect(`${source}\n${config}`).not.toContain("script-src 'self' 'unsafe-inline'");
    expect(source).toContain("'strict-dynamic'");
    expect(source).toContain("'nonce-${nonce}'");
    expect(source).toContain("`form-action 'self' ${drupalOrigin}`");
    expect(source).not.toContain("form-action *");
  });
});
