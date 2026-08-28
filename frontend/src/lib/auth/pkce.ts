import { createHash, randomBytes } from "node:crypto";

export type PkcePair = Readonly<{
  challenge: string;
  verifier: string;
}>;

export function createPkcePair(): PkcePair {
  const verifier = randomBytes(64).toString("base64url");
  const challenge = createHash("sha256").update(verifier).digest("base64url");

  return { challenge, verifier };
}

export function createOAuthState(): string {
  return randomBytes(32).toString("base64url");
}
