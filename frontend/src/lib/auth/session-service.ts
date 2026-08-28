import "server-only";

import { randomBytes } from "node:crypto";

import { getAuthConfig } from "@/lib/auth/config";
import { AuthenticationRequiredError } from "@/lib/auth/errors";
import {
  refreshAccessToken,
  revokeOAuthSession,
} from "@/lib/auth/oauth-client";
import type { OAuthTokenSet, StoredSession } from "@/lib/auth/session";
import type { SessionStore } from "@/lib/auth/session-store";
import { getSessionStore } from "@/lib/auth/session-store-factory";

const REFRESH_WINDOW_MS = 30_000;

export class SessionService {
  constructor(private readonly store: SessionStore) {}

  async create(tokens: OAuthTokenSet): Promise<Readonly<{ expiresAt: number; id: string }>> {
    const now = Date.now();
    const session: StoredSession = {
      accessToken: tokens.accessToken,
      accessTokenExpiresAt: now + tokens.expiresIn * 1_000,
      createdAt: now,
      expiresAt: now + getAuthConfig().sessionTtlSeconds * 1_000,
      refreshToken: tokens.refreshToken,
      scope: tokens.scope,
    };
    const id = randomBytes(32).toString("base64url");

    await this.store.set(id, session);
    return { expiresAt: session.expiresAt, id };
  }

  async delete(sessionId: string): Promise<void> {
    await this.store.delete(sessionId);
  }

  async exists(sessionId: string): Promise<boolean> {
    return (await this.store.get(sessionId)) !== null;
  }

  async terminate(sessionId: string): Promise<boolean> {
    return this.store.runExclusive(sessionId, async () => {
      try {
        const current = await this.store.get(sessionId);
        if (!current) {
          return true;
        }

        const firstResult = await revokeOAuthSession(
          current.accessToken,
          current.refreshToken,
        );
        if (firstResult === "revoked") {
          return true;
        }

        const refreshed = await refreshAccessToken(current.refreshToken);
        return await revokeOAuthSession(
          refreshed.accessToken,
          refreshed.refreshToken,
        ) === "revoked";
      } catch {
        return false;
      } finally {
        await this.store.delete(sessionId);
      }
    });
  }

  async getAccessToken(sessionId: string): Promise<string> {
    const session = await this.store.get(sessionId);
    if (!session) {
      throw new AuthenticationRequiredError();
    }

    if (session.accessTokenExpiresAt > Date.now() + REFRESH_WINDOW_MS) {
      return session.accessToken;
    }

    return this.refreshIfCurrent(sessionId, session.accessToken, false);
  }

  async refreshAfterRejection(
    sessionId: string,
    rejectedAccessToken: string,
  ): Promise<string> {
    return this.refreshIfCurrent(sessionId, rejectedAccessToken, true);
  }

  private async refreshIfCurrent(
    sessionId: string,
    observedAccessToken: string,
    rejected: boolean,
  ): Promise<string> {
    return this.store.runExclusive(sessionId, async () => {
      const current = await this.store.get(sessionId);
      if (!current) {
        throw new AuthenticationRequiredError();
      }

      if (this.canReuseAfterWaiting(current, observedAccessToken, rejected)) {
        return current.accessToken;
      }

      return this.replaceTokens(sessionId, current);
    });
  }

  private canReuseAfterWaiting(
    current: StoredSession,
    observedAccessToken: string,
    rejected: boolean,
  ): boolean {
    if (current.accessToken !== observedAccessToken) {
      return true;
    }

    return !rejected && current.accessTokenExpiresAt > Date.now() + REFRESH_WINDOW_MS;
  }

  private async replaceTokens(sessionId: string, session: StoredSession): Promise<string> {
    try {
      const tokens = await refreshAccessToken(session.refreshToken);
      const refreshed: StoredSession = {
        ...session,
        accessToken: tokens.accessToken,
        accessTokenExpiresAt: Date.now() + tokens.expiresIn * 1_000,
        refreshToken: tokens.refreshToken,
        scope: tokens.scope,
      };

      await this.store.set(sessionId, refreshed);
      return refreshed.accessToken;
    } catch {
      await this.store.delete(sessionId);
      throw new AuthenticationRequiredError();
    }
  }
}

let service: SessionService | undefined;

export function getSessionService(): SessionService {
  service ??= new SessionService(getSessionStore());
  return service;
}
