import "server-only";

import type { StoredSession } from "@/lib/auth/session";

export interface SessionStore {
  delete(sessionId: string): Promise<void>;
  get(sessionId: string): Promise<StoredSession | null>;
  runExclusive<T>(sessionId: string, operation: () => Promise<T>): Promise<T>;
  set(sessionId: string, session: StoredSession): Promise<void>;
}
