// @vitest-environment node

import { NextRequest } from "next/server";
import { beforeEach, describe, expect, it, vi } from "vitest";

const {
  createMock,
  createSessionCookieMock,
  decodeSessionCookieMock,
  exchangeAuthorizationCodeMock,
  readOAuthTransactionCookieMock,
  terminateMock,
} = vi.hoisted(() => ({
  createMock: vi.fn(),
  createSessionCookieMock: vi.fn(),
  decodeSessionCookieMock: vi.fn(),
  exchangeAuthorizationCodeMock: vi.fn(),
  readOAuthTransactionCookieMock: vi.fn(),
  terminateMock: vi.fn(),
}));

vi.mock("server-only", () => ({}));
vi.mock("@/lib/auth/config", () => ({
  getAuthConfig: () => ({ appUrl: "https://voting.example.test" }),
}));
vi.mock("@/lib/auth/cookies", () => ({
  createSessionCookie: createSessionCookieMock,
  decodeSessionCookie: decodeSessionCookieMock,
  OAUTH_COOKIE_NAME: "__Host-nttdata-oauth",
  protectedCookieOptions: (maxAge: number) => ({
    httpOnly: true,
    maxAge,
    path: "/",
    sameSite: "lax",
    secure: true,
  }),
  readOAuthTransactionCookie: readOAuthTransactionCookieMock,
  SESSION_COOKIE_NAME: "__Host-nttdata-session",
}));
vi.mock("@/lib/auth/oauth-client", () => ({
  exchangeAuthorizationCode: exchangeAuthorizationCodeMock,
}));
vi.mock("@/lib/auth/session-service", () => ({
  getSessionService: () => ({
    create: createMock,
    terminate: terminateMock,
  }),
}));

import { GET } from "@/app/api/auth/callback/drupal/route";

describe("GET /api/auth/callback/drupal", () => {
  beforeEach(() => {
    vi.clearAllMocks();
    readOAuthTransactionCookieMock.mockResolvedValue({
      codeVerifier: "verifier",
      returnTo: "/questions",
      state: "state-value",
    });
    exchangeAuthorizationCodeMock.mockResolvedValue({
      accessToken: "new-access-token",
      expiresIn: 300,
      refreshToken: "new-refresh-token",
      scope: "read vote",
    });
    decodeSessionCookieMock.mockResolvedValue("previous-session-id");
    terminateMock.mockResolvedValue(true);
    createMock.mockResolvedValue({
      expiresAt: Date.now() + 300_000,
      id: "new-session-id",
    });
    createSessionCookieMock.mockResolvedValue("new-signed-cookie");
  });

  it("terminates the previous session before creating its replacement", async () => {
    const request = new NextRequest(
      "https://voting.example.test/api/auth/callback/drupal" +
        "?code=authorization-code&state=state-value",
      {
        headers: {
          Cookie:
            "__Host-nttdata-oauth=transaction; " +
            "__Host-nttdata-session=previous-cookie",
        },
      },
    );

    const response = await GET(request);

    expect(terminateMock).toHaveBeenCalledWith("previous-session-id");
    expect(terminateMock.mock.invocationCallOrder[0]).toBeLessThan(
      createMock.mock.invocationCallOrder[0]!,
    );
    expect(createMock).toHaveBeenCalledOnce();
    expect(response.status).toBe(307);
    expect(response.headers.get("Location")).toBe(
      "https://voting.example.test/questions",
    );
  });
});
