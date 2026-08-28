import "server-only";

import { z } from "zod";

import { getAuthConfig } from "@/lib/auth/config";
import { OAuthFlowError } from "@/lib/auth/errors";
import type { OAuthTokenSet } from "@/lib/auth/session";

const tokenResponseSchema = z.object({
  access_token: z.string().min(1),
  expires_in: z.number().int().positive(),
  refresh_token: z.string().min(1).optional(),
  scope: z.string().default(""),
  token_type: z.string().min(1),
});

type TokenRequest = Readonly<{
  code?: string;
  codeVerifier?: string;
  grantType: "authorization_code" | "refresh_token";
  refreshToken?: string;
}>;

export type OAuthRevocationResult = "revoked" | "unauthorized";

export async function exchangeAuthorizationCode(
  code: string,
  codeVerifier: string,
): Promise<OAuthTokenSet> {
  return requestTokens({ code, codeVerifier, grantType: "authorization_code" });
}

export async function refreshAccessToken(
  refreshToken: string,
): Promise<OAuthTokenSet> {
  return requestTokens({ grantType: "refresh_token", refreshToken });
}

export async function revokeOAuthSession(
  accessToken: string,
  refreshToken: string,
): Promise<OAuthRevocationResult> {
  const config = getAuthConfig();
  const response = await fetch(
    `${config.drupalInternalUrl}/oauth/nttdata/revoke-session`,
    {
      body: JSON.stringify({ refresh_token: refreshToken }),
      cache: "no-store",
      headers: {
        Authorization: `Bearer ${accessToken}`,
        "Content-Type": "application/json",
      },
      method: "POST",
      signal: AbortSignal.timeout(8_000),
    },
  );

  if (response.status === 401) {
    return "unauthorized";
  }

  if (!response.ok) {
    throw new OAuthFlowError("Drupal rejected the OAuth2 session revocation.");
  }

  return "revoked";
}

async function requestTokens(request: TokenRequest): Promise<OAuthTokenSet> {
  const config = getAuthConfig();
  const response = await fetch(`${config.drupalInternalUrl}/oauth/token`, {
    body: createTokenRequestBody(request),
    cache: "no-store",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    method: "POST",
    signal: AbortSignal.timeout(8_000),
  });
  const payload: unknown = await response.json().catch(() => null);
  const parsed = tokenResponseSchema.safeParse(payload);
  if (!response.ok || !parsed.success) {
    throw new OAuthFlowError("Drupal rejected the OAuth2 token exchange.");
  }

  const nextRefreshToken = parsed.data.refresh_token ?? request.refreshToken;
  if (!nextRefreshToken) {
    throw new OAuthFlowError("The OAuth2 response did not include a refresh token.");
  }

  return {
    accessToken: parsed.data.access_token,
    expiresIn: parsed.data.expires_in,
    refreshToken: nextRefreshToken,
    scope: parsed.data.scope,
  };
}

function createTokenRequestBody(request: TokenRequest): URLSearchParams {
  const config = getAuthConfig();
  const body = new URLSearchParams({
    client_id: config.clientId,
    grant_type: request.grantType,
  });

  if (request.grantType === "refresh_token") {
    body.set("refresh_token", request.refreshToken ?? "");
    return body;
  }

  body.set("code", request.code ?? "");
  body.set("code_verifier", request.codeVerifier ?? "");
  body.set("redirect_uri", `${config.appUrl}/api/auth/callback/drupal`);
  return body;
}
