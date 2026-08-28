// @vitest-environment node

import { afterEach, describe, expect, it, vi } from "vitest";

import { DrupalApiClient } from "@/lib/drupal/client";

vi.mock("server-only", () => ({}));

afterEach(() => {
  vi.restoreAllMocks();
  vi.unstubAllGlobals();
});

describe("DrupalApiClient", () => {
  it("refreshes the exact token rejected by Drupal before one retry", async () => {
    const sessions = {
      getAccessToken: vi.fn().mockResolvedValue("access-token-old"),
      refreshAfterRejection: vi.fn().mockResolvedValue("access-token-current"),
    };
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(Response.json(problem(401), { status: 401 }))
      .mockResolvedValueOnce(Response.json({
        data: [],
        meta: { limit: 20, offset: 0, total: 0 },
      }));
    vi.stubGlobal("fetch", fetchMock);
    const client = new DrupalApiClient(
      sessions,
      "https://drupal.internal",
      "https://drupal.example.test",
    );

    await client.listQuestions("session-id", 0, 20);

    expect(sessions.refreshAfterRejection).toHaveBeenCalledWith(
      "session-id",
      "access-token-old",
    );
    expect(authorizationHeader(fetchMock.mock.calls[0]!)).toBe("Bearer access-token-old");
    expect(authorizationHeader(fetchMock.mock.calls[1]!)).toBe("Bearer access-token-current");
    expect(fetchMock).toHaveBeenCalledTimes(2);
  });
});

function authorizationHeader(call: unknown[]): string | null {
  const init = call[1] as RequestInit;
  return new Headers(init.headers).get("Authorization");
}

function problem(status: number) {
  return {
    detail: "Authentication is required.",
    instance: "/api/v1/questions",
    status,
    title: "Authentication required",
    type: "urn:nttdata:voting:problem:authentication-required",
  };
}
