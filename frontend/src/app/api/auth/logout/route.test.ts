// @vitest-environment node

import { NextRequest } from "next/server";
import { beforeEach, describe, expect, it, vi } from "vitest";

const { decodeSessionCookieMock, terminateMock } = vi.hoisted(() => ({
  decodeSessionCookieMock: vi.fn(),
  terminateMock: vi.fn(),
}));

vi.mock("server-only", () => ({}));
vi.mock("@/lib/auth/config", () => ({
  getAuthConfig: () => ({
    appUrl: "https://voting.example.test",
    drupalPublicUrl: "https://drupal.example.test",
  }),
}));
vi.mock("@/lib/auth/cookies", () => ({
  decodeSessionCookie: decodeSessionCookieMock,
  protectedCookieOptions: (maxAge: number) => ({
    httpOnly: true,
    maxAge,
    path: "/",
    sameSite: "lax",
    secure: true,
  }),
  SESSION_COOKIE_NAME: "__Host-nttdata-session",
}));
vi.mock("@/lib/auth/session-service", () => ({
  getSessionService: () => ({ terminate: terminateMock }),
}));

import { POST } from "@/app/api/auth/logout/route";

describe("POST /api/auth/logout", () => {
  beforeEach(() => {
    decodeSessionCookieMock.mockReset();
    terminateMock.mockReset();
  });

  it("revokes the BFF session and continues through the Drupal logout form", async () => {
    decodeSessionCookieMock.mockResolvedValue("session-id");
    terminateMock.mockResolvedValue(true);
    const request = new NextRequest(
      "https://voting.example.test/api/auth/logout",
      {
        headers: {
          Cookie: "__Host-nttdata-session=signed-cookie",
          Origin: "https://voting.example.test",
        },
        method: "POST",
      },
    );

    const response = await POST(request);

    expect(terminateMock).toHaveBeenCalledWith("session-id");
    expect(response.status).toBe(303);
    const location = new URL(response.headers.get("Location")!);
    expect(`${location.origin}${location.pathname}`).toBe(
      "https://drupal.example.test/oauth/nttdata/logout",
    );
    expect(location.searchParams.get("return_to")).toBe(
      "https://voting.example.test/login",
    );
    expect(response.headers.get("Set-Cookie")).toContain(
      "__Host-nttdata-session=",
    );
  });
});
