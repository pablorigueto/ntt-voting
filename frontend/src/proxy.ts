import { NextRequest, NextResponse } from "next/server";

import {
  decodeSessionCookie,
  SESSION_COOKIE_NAME,
} from "@/lib/auth/cookies";

export async function proxy(request: NextRequest): Promise<NextResponse> {
  const nonce = Buffer.from(crypto.randomUUID()).toString("base64");
  const contentSecurityPolicy = createContentSecurityPolicy(nonce);
  const requestHeaders = new Headers(request.headers);
  requestHeaders.set("Content-Security-Policy", contentSecurityPolicy);
  requestHeaders.set("x-nonce", nonce);

  const response = await routeRequest(request, requestHeaders);
  response.headers.set("Content-Security-Policy", contentSecurityPolicy);

  return response;
}

async function routeRequest(
  request: NextRequest,
  requestHeaders: Headers,
): Promise<NextResponse> {
  if (!isProtectedRoute(request.nextUrl.pathname)) {
    return NextResponse.next({ request: { headers: requestHeaders } });
  }

  const cookie = request.cookies.get(SESSION_COOKIE_NAME)?.value;
  if (await decodeSessionCookie(cookie)) {
    return NextResponse.next({ request: { headers: requestHeaders } });
  }

  const loginUrl = new URL("/login", request.url);
  loginUrl.searchParams.set(
    "returnTo",
    `${request.nextUrl.pathname}${request.nextUrl.search}`,
  );

  return NextResponse.redirect(loginUrl);
}

function isProtectedRoute(pathname: string): boolean {
  return pathname === "/questions" || pathname.startsWith("/questions/");
}

function createContentSecurityPolicy(nonce: string): string {
  const isDevelopment = process.env.NODE_ENV === "development";
  const drupalOrigin = new URL(
    process.env.DRUPAL_PUBLIC_URL ?? "https://nttdata-voting.lndo.site",
  ).origin;
  const directives = [
    "default-src 'self'",
    "base-uri 'self'",
    "connect-src 'self'",
    "font-src 'self' data:",
    `form-action 'self' ${drupalOrigin}`,
    "frame-ancestors 'none'",
    `img-src 'self' data: blob: ${drupalOrigin}`,
    "object-src 'none'",
    `script-src 'self' 'nonce-${nonce}' 'strict-dynamic'${isDevelopment ? " 'unsafe-eval'" : ""}`,
    `style-src 'self' 'nonce-${nonce}'${isDevelopment ? " 'unsafe-inline'" : ""}`,
  ];
  if (!isDevelopment && process.env.APP_URL?.startsWith("https://") === true) {
    directives.push("upgrade-insecure-requests");
  }

  return directives.join("; ");
}

export const config = {
  matcher: [
    {
      missing: [
        { key: "next-router-prefetch", type: "header" },
        { key: "purpose", type: "header", value: "prefetch" },
      ],
      source: "/((?!api|_next/static|_next/image|favicon.ico).*)",
    },
  ],
};
