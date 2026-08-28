// @vitest-environment node

import { afterEach, describe, expect, it, vi } from "vitest";

import { revokeOAuthSession } from "@/lib/auth/oauth-client";

vi.mock("server-only", () => ({}));
vi.mock("@/lib/auth/config", () => ({
  getAuthConfig: () => ({
    appUrl: "https://voting.example.test",
    clientId: "client-id",
    drupalInternalUrl: "https://drupal.internal",
    drupalPublicUrl: "https://drupal.example.test",
    scopes: ["read"],
    sessionTtlSeconds: 300,
  }),
}));

afterEach(() => {
  vi.restoreAllMocks();
  vi.unstubAllGlobals();
});

describe("revokeOAuthSession", () => {
  it("sends both OAuth credentials only to the internal revocation endpoint", async () => {
    const fetchMock = vi.fn().mockResolvedValue(new Response(null, { status: 204 }));
    vi.stubGlobal("fetch", fetchMock);

    await expect(
      revokeOAuthSession("access-token", "refresh-token"),
    ).resolves.toBe("revoked");

    expect(fetchMock).toHaveBeenCalledOnce();
    const [url, init] = fetchMock.mock.calls[0]!;
    expect(url).toBe("https://drupal.internal/oauth/nttdata/revoke-session");
    expect(new Headers((init as RequestInit).headers).get("Authorization"))
      .toBe("Bearer access-token");
    expect(JSON.parse((init as RequestInit).body as string)).toEqual({
      refresh_token: "refresh-token",
    });
  });

  it("reports an expired access token without treating it as a terminal error", async () => {
    vi.stubGlobal(
      "fetch",
      vi.fn().mockResolvedValue(new Response(null, { status: 401 })),
    );

    await expect(
      revokeOAuthSession("expired-access-token", "refresh-token"),
    ).resolves.toBe("unauthorized");
  });
});
