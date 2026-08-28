import { describe, expect, it } from "vitest";

import { parseStoredSession } from "@/lib/auth/session";

const VALID_SESSION = {
  accessToken: "access-token",
  accessTokenExpiresAt: 2_000_000_000_000,
  createdAt: 1_000,
  expiresAt: 2_000_000_100_000,
  refreshToken: "refresh-token",
  scope: "read vote",
};

describe("parseStoredSession", () => {
  it("accepts the strict persisted session contract", () => {
    expect(parseStoredSession(JSON.stringify(VALID_SESSION))).toEqual(VALID_SESSION);
  });

  it("rejects malformed or unexpected persisted data", () => {
    expect(parseStoredSession("not-json")).toBeNull();
    expect(
      parseStoredSession(JSON.stringify({ ...VALID_SESSION, unexpected: true })),
    ).toBeNull();
  });
});
