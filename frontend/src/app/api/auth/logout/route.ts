import { NextRequest, NextResponse } from "next/server";

import { getAuthConfig } from "@/lib/auth/config";
import {
  decodeSessionCookie,
  protectedCookieOptions,
  SESSION_COOKIE_NAME,
} from "@/lib/auth/cookies";
import { getSessionService } from "@/lib/auth/session-service";
import { assertSameOrigin, BffRequestError, noStoreHeaders } from "@/lib/http/bff";

export const runtime = "nodejs";

export async function POST(request: NextRequest): Promise<NextResponse> {
  try {
    assertSameOrigin(request);
  } catch (error) {
    if (error instanceof BffRequestError) {
      return NextResponse.json(
        { code: error.code, message: error.message },
        { headers: noStoreHeaders(crypto.randomUUID()), status: error.status },
      );
    }

    throw error;
  }

  const sessionId = await decodeSessionCookie(
    request.cookies.get(SESSION_COOKIE_NAME)?.value,
  );
  if (sessionId) {
    const revoked = await getSessionService().terminate(sessionId);
    if (!revoked) {
      console.error("OAuth session revocation failed during logout.");
    }
  }

  const config = getAuthConfig();
  const returnTo = new URL("/login", config.appUrl);
  const destination = new URL("/oauth/nttdata/logout", config.drupalPublicUrl);
  destination.searchParams.set("return_to", returnTo.toString());
  const response = NextResponse.redirect(destination, 303);
  response.cookies.set(SESSION_COOKIE_NAME, "", protectedCookieOptions(0));
  response.headers.set("Cache-Control", "no-store, private");
  return response;
}
