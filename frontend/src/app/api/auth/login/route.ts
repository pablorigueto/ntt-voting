import { NextRequest, NextResponse } from "next/server";

import { getAuthConfig } from "@/lib/auth/config";
import {
  createOAuthTransactionCookie,
  OAUTH_COOKIE_NAME,
  protectedCookieOptions,
} from "@/lib/auth/cookies";
import { createOAuthState, createPkcePair } from "@/lib/auth/pkce";
import { isSafeReturnPath } from "@/lib/auth/return-path";

export const runtime = "nodejs";

export async function GET(request: NextRequest): Promise<NextResponse> {
  const config = getAuthConfig();
  const requestedReturnTo = request.nextUrl.searchParams.get("returnTo");
  const returnTo = isSafeReturnPath(requestedReturnTo) ? requestedReturnTo : "/questions";
  const state = createOAuthState();
  const pkce = createPkcePair();
  const authorizationUrl = new URL("/oauth/authorize", config.drupalPublicUrl);

  authorizationUrl.searchParams.set("client_id", config.clientId);
  authorizationUrl.searchParams.set("code_challenge", pkce.challenge);
  authorizationUrl.searchParams.set("code_challenge_method", "S256");
  authorizationUrl.searchParams.set("redirect_uri", `${config.appUrl}/api/auth/callback/drupal`);
  authorizationUrl.searchParams.set("response_type", "code");
  authorizationUrl.searchParams.set("scope", config.scopes.join(" "));
  authorizationUrl.searchParams.set("state", state);

  const transaction = await createOAuthTransactionCookie({
    codeVerifier: pkce.verifier,
    returnTo,
    state,
  });
  const response = NextResponse.redirect(authorizationUrl);
  response.cookies.set(OAUTH_COOKIE_NAME, transaction, protectedCookieOptions(600));
  response.headers.set("Cache-Control", "no-store, private");

  return response;
}
