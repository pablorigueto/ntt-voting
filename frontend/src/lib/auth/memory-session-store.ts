import "server-only";

import { KeyedAsyncLock } from "@/lib/auth/keyed-async-lock";
import type { StoredSession } from "@/lib/auth/session";
import type { SessionStore } from "@/lib/auth/session-store";

const sessions = new Map<string, StoredSession>();
const refreshLocks = new KeyedAsyncLock();

export class MemorySessionStore implements SessionStore {
  async delete(sessionId: string): Promise<void> {
    sessions.delete(sessionId);
  }

  async get(sessionId: string): Promise<StoredSession | null> {
    const session = sessions.get(sessionId);
    if (!session) {
      return null;
    }

    if (session.expiresAt > Date.now()) {
      return session;
    }

    sessions.delete(sessionId);
    return null;
  }

  async runExclusive<T>(sessionId: string, operation: () => Promise<T>): Promise<T> {
    return refreshLocks.runExclusive(sessionId, operation);
  }

  async set(sessionId: string, session: StoredSession): Promise<void> {
    sessions.set(sessionId, session);
  }
}
