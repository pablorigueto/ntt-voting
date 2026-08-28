// @vitest-environment node

import { beforeEach, describe, expect, it, vi } from "vitest";

import { KeyedAsyncLock } from "@/lib/auth/keyed-async-lock";
import type { StoredSession } from "@/lib/auth/session";
import { SessionService } from "@/lib/auth/session-service";
import type { SessionStore } from "@/lib/auth/session-store";

const { refreshAccessTokenMock, revokeOAuthSessionMock } = vi.hoisted(() => ({
  refreshAccessTokenMock: vi.fn(),
  revokeOAuthSessionMock: vi.fn(),
}));

vi.mock("server-only", () => ({}));
vi.mock("@/lib/auth/oauth-client", () => ({
  refreshAccessToken: refreshAccessTokenMock,
  revokeOAuthSession: revokeOAuthSessionMock,
}));

describe("SessionService", () => {
  beforeEach(() => {
    refreshAccessTokenMock.mockReset();
    revokeOAuthSessionMock.mockReset();
  });

  it("refreshes a rejected OAuth token only once under concurrent requests", async () => {
    const session = freshSession("access-token-rejected");
    const store: SessionStore = new TestSessionStore(session);
    const service = new SessionService(store);
    refreshAccessTokenMock.mockImplementation(async () => {
      await delay(5);
      return {
        accessToken: "access-token-refreshed",
        expiresIn: 300,
        refreshToken: "refresh-token-rotated",
        scope: "read vote",
      };
    });

    const tokens = await Promise.all(
      Array.from(
        { length: 12 },
        () => service.refreshAfterRejection("session-id", "access-token-rejected"),
      ),
    );

    expect(new Set(tokens)).toEqual(new Set(["access-token-refreshed"]));
    expect(refreshAccessTokenMock).toHaveBeenCalledOnce();
    expect((await store.get("session-id"))?.refreshToken).toBe("refresh-token-rotated");
  });

  it("reuses a token already rotated while a delayed 401 waits for the lock", async () => {
    const store: SessionStore = new TestSessionStore(freshSession("access-token-current"));
    const service = new SessionService(store);

    const token = await service.refreshAfterRejection("session-id", "access-token-old");

    expect(token).toBe("access-token-current");
    expect(refreshAccessTokenMock).not.toHaveBeenCalled();
  });

  it("refreshes an expiring token only once during proactive reads", async () => {
    const store: SessionStore = new TestSessionStore(expiredSession());
    const service = new SessionService(store);
    refreshAccessTokenMock.mockResolvedValue({
      accessToken: "access-token-refreshed",
      expiresIn: 300,
      refreshToken: "refresh-token-rotated",
      scope: "read vote",
    });

    const tokens = await Promise.all(
      Array.from({ length: 12 }, () => service.getAccessToken("session-id")),
    );

    expect(new Set(tokens)).toEqual(new Set(["access-token-refreshed"]));
    expect(refreshAccessTokenMock).toHaveBeenCalledOnce();
  });

  it("revokes the remote OAuth session before deleting the local session", async () => {
    const store: SessionStore = new TestSessionStore(freshSession("access-token"));
    const service = new SessionService(store);
    revokeOAuthSessionMock.mockResolvedValue("revoked");

    await expect(service.terminate("session-id")).resolves.toBe(true);

    expect(revokeOAuthSessionMock).toHaveBeenCalledWith(
      "access-token",
      "refresh-token-original",
    );
    expect(refreshAccessTokenMock).not.toHaveBeenCalled();
    expect(await store.get("session-id")).toBeNull();
  });

  it("refreshes once before retrying revocation after an unauthorized access token", async () => {
    const store: SessionStore = new TestSessionStore(freshSession("access-token-expired"));
    const service = new SessionService(store);
    revokeOAuthSessionMock
      .mockResolvedValueOnce("unauthorized")
      .mockResolvedValueOnce("revoked");
    refreshAccessTokenMock.mockResolvedValue({
      accessToken: "access-token-refreshed",
      expiresIn: 300,
      refreshToken: "refresh-token-rotated",
      scope: "read vote",
    });

    await expect(service.terminate("session-id")).resolves.toBe(true);

    expect(refreshAccessTokenMock).toHaveBeenCalledOnce();
    expect(revokeOAuthSessionMock).toHaveBeenNthCalledWith(
      2,
      "access-token-refreshed",
      "refresh-token-rotated",
    );
    expect(await store.get("session-id")).toBeNull();
  });

  it("deletes the local session when remote revocation fails", async () => {
    const store: SessionStore = new TestSessionStore(freshSession("access-token"));
    const service = new SessionService(store);
    revokeOAuthSessionMock.mockRejectedValue(new Error("Drupal unavailable"));

    await expect(service.terminate("session-id")).resolves.toBe(false);

    expect(await store.get("session-id")).toBeNull();
  });
});

class TestSessionStore implements SessionStore {
  private readonly lock = new KeyedAsyncLock();

  constructor(private session: StoredSession | null) {}

  async delete(): Promise<void> {
    this.session = null;
  }

  async get(): Promise<StoredSession | null> {
    return this.session;
  }

  async runExclusive<T>(sessionId: string, operation: () => Promise<T>): Promise<T> {
    return this.lock.runExclusive(sessionId, operation);
  }

  async set(_sessionId: string, session: StoredSession): Promise<void> {
    this.session = session;
  }
}

function expiredSession(): StoredSession {
  const now = Date.now();
  return {
    accessToken: "access-token-expired",
    accessTokenExpiresAt: now - 1,
    createdAt: now - 1_000,
    expiresAt: now + 300_000,
    refreshToken: "refresh-token-original",
    scope: "read vote",
  };
}

function freshSession(accessToken: string): StoredSession {
  const session = expiredSession();
  return {
    ...session,
    accessToken,
    accessTokenExpiresAt: Date.now() + 300_000,
  };
}

async function delay(milliseconds: number): Promise<void> {
  await new Promise((resolve) => setTimeout(resolve, milliseconds));
}
