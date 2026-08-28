import { timingSafeEqual } from "node:crypto";

import { NextRequest, NextResponse } from "next/server";

import { getAuthConfig } from "@/lib/auth/config";
import {
  createSessionCookie,
  decodeSessionCookie,
  OAUTH_COOKIE_NAME,
  protectedCookieOptions,
  readOAuthTransactionCookie,
  SESSION_COOKIE_NAME,
} from "@/lib/auth/cookies";
import { exchangeAuthorizationCode } from "@/lib/auth/oauth-client";
import { getSessionService } from "@/lib/auth/session-service";

export const runtime = "nodejs";

export async function GET(request: NextRequest): Promise<NextResponse> {
  const transaction = await readOAuthTransactionCookie(
    request.cookies.get(OAUTH_COOKIE_NAME)?.value,
  );
  const code = request.nextUrl.searchParams.get("code");
  const state = request.nextUrl.searchParams.get("state");
  const oauthError = request.nextUrl.searchParams.get("error");

  if (oauthError || !code || !state || !transaction || !statesMatch(state, transaction.state)) {
    return failedLoginResponse("invalid_callback");
  }

  try {
    const tokens = await exchangeAuthorizationCode(code, transaction.codeVerifier);
    const sessions = getSessionService();
    const previousSessionId = await decodeSessionCookie(
      request.cookies.get(SESSION_COOKIE_NAME)?.value,
    );
    if (previousSessionId && !(await sessions.terminate(previousSessionId))) {
      console.error("Previous OAuth session revocation failed during login.");
    }

    const session = await sessions.create(tokens);
    const cookie = await createSessionCookie(session.id, session.expiresAt);
    const response = NextResponse.redirect(
      new URL(transaction.returnTo, getAuthConfig().appUrl),
    );

    response.cookies.set(
      SESSION_COOKIE_NAME,
      cookie,
      protectedCookieOptions(Math.floor((session.expiresAt - Date.now()) / 1_000)),
    );
    clearOAuthCookie(response);
    response.headers.set("Cache-Control", "no-store, private");
    return response;
  } catch (error) {
    console.error("OAuth callback failed.", {
      message: error instanceof Error ? error.message : "Unknown error",
      name: error instanceof Error ? error.name : "UnknownError",
    });
    return failedLoginResponse("oauth_exchange");
  }
}

function failedLoginResponse(reason: string): NextResponse {
  const destination = new URL("/login", getAuthConfig().appUrl);
  destination.searchParams.set("error", reason);
  const response = NextResponse.redirect(destination);
  clearOAuthCookie(response);
  response.headers.set("Cache-Control", "no-store, private");
  return response;
}

function clearOAuthCookie(response: NextResponse): void {
  response.cookies.set(OAUTH_COOKIE_NAME, "", protectedCookieOptions(0));
}

function statesMatch(received: string, expected: string): boolean {
  const receivedBuffer = Buffer.from(received);
  const expectedBuffer = Buffer.from(expected);
  if (receivedBuffer.length !== expectedBuffer.length) {
    return false;
  }

  return timingSafeEqual(receivedBuffer, expectedBuffer);
}
