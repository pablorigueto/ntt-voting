import { createHash } from "node:crypto";

import { describe, expect, it } from "vitest";

import { createOAuthState, createPkcePair } from "@/lib/auth/pkce";

describe("PKCE", () => {
  it("creates an S256 challenge from a high-entropy verifier", () => {
    const pair = createPkcePair();
    const expected = createHash("sha256").update(pair.verifier).digest("base64url");

    expect(pair.verifier.length).toBeGreaterThanOrEqual(43);
    expect(pair.challenge).toBe(expected);
  });

  it("creates independent OAuth state values", () => {
    const first = createOAuthState();
    const second = createOAuthState();

    expect(first).not.toBe(second);
    expect(first.length).toBeGreaterThanOrEqual(32);
  });
});
