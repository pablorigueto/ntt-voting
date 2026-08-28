import "server-only";

import { getAuthConfig } from "@/lib/auth/config";
import { MemorySessionStore } from "@/lib/auth/memory-session-store";
import { RedisSessionStore } from "@/lib/auth/redis-session-store";
import type { SessionStore } from "@/lib/auth/session-store";

let store: SessionStore | undefined;

export function getSessionStore(): SessionStore {
  if (store) {
    return store;
  }

  if (process.env.SESSION_STORE_DRIVER === "memory") {
    if (process.env.NODE_ENV === "production" && !isLoopbackApplication()) {
      throw new Error("The in-memory session store cannot be used in production.");
    }

    store = new MemorySessionStore();
    return store;
  }

  store = new RedisSessionStore();
  return store;
}

function isLoopbackApplication(): boolean {
  const hostname = new URL(getAuthConfig().appUrl).hostname;
  return hostname === "localhost" || hostname === "127.0.0.1";
}
