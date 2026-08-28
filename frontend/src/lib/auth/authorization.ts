import "server-only";

import { redirect } from "next/navigation";

import { readSessionId } from "@/lib/auth/cookies";
import { isSafeReturnPath } from "@/lib/auth/return-path";
import { getSessionService } from "@/lib/auth/session-service";

export async function requireSession(returnTo: string): Promise<string> {
  const sessionId = await readSessionId();
  if (!sessionId) {
    redirectToLogin(returnTo);
  }

  if (await getSessionService().exists(sessionId)) {
    return sessionId;
  }

  redirectToLogin(returnTo);
}

export async function hasActiveSession(): Promise<boolean> {
  const sessionId = await readSessionId();
  return sessionId ? getSessionService().exists(sessionId) : false;
}

function redirectToLogin(returnTo: string): never {
  const safeReturnTo = isSafeReturnPath(returnTo) ? returnTo : "/questions";
  redirect(`/login?returnTo=${encodeURIComponent(safeReturnTo)}`);
}
