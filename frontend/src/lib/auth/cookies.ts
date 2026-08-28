import "server-only";

import { createHash } from "node:crypto";

import { EncryptJWT, jwtDecrypt, jwtVerify, SignJWT } from "jose";
import { cookies } from "next/headers";
import { z } from "zod";

import { getAuthConfig, getSessionSecret } from "@/lib/auth/config";

export const SESSION_COOKIE_NAME = "__Host-nttdata-session";
export const OAUTH_COOKIE_NAME = "__Host-nttdata-oauth";

const sessionClaimsSchema = z.object({ sid: z.string().min(32) });
const transactionClaimsSchema = z.object({
  codeVerifier: z.string().min(43),
  returnTo: z.string().startsWith("/"),
  state: z.string().min(32),
});

export type OAuthTransaction = z.infer<typeof transactionClaimsSchema>;

export async function createSessionCookie(
  sessionId: string,
  expiresAt: number,
): Promise<string> {
  return new SignJWT({ sid: sessionId })
    .setProtectedHeader({ alg: "HS256", typ: "JWT" })
    .setAudience("nttdata-voting-session")
    .setExpirationTime(Math.floor(expiresAt / 1_000))
    .setIssuedAt()
    .setIssuer(getAuthConfig().appUrl)
    .sign(getSessionSecret());
}

export async function readSessionId(): Promise<string | null> {
  const value = (await cookies()).get(SESSION_COOKIE_NAME)?.value;
  return decodeSessionCookie(value);
}

export async function decodeSessionCookie(value?: string): Promise<string | null> {
  if (!value) {
    return null;
  }

  try {
    const verified = await jwtVerify(value, getSessionSecret(), {
      algorithms: ["HS256"],
      audience: "nttdata-voting-session",
      issuer: getAuthConfig().appUrl,
    });
    const claims = sessionClaimsSchema.parse(verified.payload);
    return claims.sid;
  } catch {
    return null;
  }
}

export async function createOAuthTransactionCookie(
  transaction: OAuthTransaction,
): Promise<string> {
  return new EncryptJWT(transaction)
    .setProtectedHeader({ alg: "dir", enc: "A256GCM", typ: "JWT" })
    .setAudience("nttdata-voting-oauth")
    .setExpirationTime("10m")
    .setIssuedAt()
    .setIssuer(getAuthConfig().appUrl)
    .encrypt(await getEncryptionKey());
}

export async function readOAuthTransactionCookie(
  value?: string,
): Promise<OAuthTransaction | null> {
  if (!value) {
    return null;
  }

  try {
    const decrypted = await jwtDecrypt(value, await getEncryptionKey(), {
      audience: "nttdata-voting-oauth",
      issuer: getAuthConfig().appUrl,
    });
    return transactionClaimsSchema.parse(decrypted.payload);
  } catch {
    return null;
  }
}

export function protectedCookieOptions(maxAge: number) {
  return {
    httpOnly: true,
    maxAge,
    path: "/",
    sameSite: "lax" as const,
    secure: true,
  };
}

async function getEncryptionKey(): Promise<Uint8Array> {
  return createHash("sha256").update(getSessionSecret()).digest();
}
