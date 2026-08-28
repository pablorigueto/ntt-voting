import "server-only";

import { randomUUID } from "node:crypto";
import { createClient, type RedisClientType } from "redis";

import { parseStoredSession, type StoredSession } from "@/lib/auth/session";
import type { SessionStore } from "@/lib/auth/session-store";

const KEY_ROOT = "nttdata:voting";
const NAMESPACE_PATTERN = /^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?$/;
const LOCK_TTL_MS = 15_000;
const LOCK_WAIT_MS = 10_000;

let clientPromise: Promise<RedisClientType> | undefined;

export class RedisSessionStore implements SessionStore {
  private readonly keyPrefix = `${redisKeyRoot()}:session:`;

  private readonly lockPrefix = `${redisKeyRoot()}:session-refresh:`;

  async delete(sessionId: string): Promise<void> {
    const client = await getClient();
    await client.del(this.key(sessionId));
  }

  async get(sessionId: string): Promise<StoredSession | null> {
    const client = await getClient();
    const value = await client.get(this.key(sessionId));
    if (!value) {
      return null;
    }

    const session = parseStoredSession(value);
    if (session && session.expiresAt > Date.now()) {
      return session;
    }

    await this.delete(sessionId);
    return null;
  }

  async runExclusive<T>(sessionId: string, operation: () => Promise<T>): Promise<T> {
    const client = await getClient();
    const key = this.lockKey(sessionId);
    const owner = randomUUID();
    await acquireLock(client, key, owner);

    try {
      return await operation();
    } finally {
      await releaseLock(client, key, owner);
    }
  }

  async set(sessionId: string, session: StoredSession): Promise<void> {
    const ttlSeconds = Math.ceil((session.expiresAt - Date.now()) / 1_000);
    if (ttlSeconds <= 0) {
      await this.delete(sessionId);
      return;
    }

    const client = await getClient();
    await client.set(this.key(sessionId), JSON.stringify(session), {
      expiration: { type: "EX", value: ttlSeconds },
    });
  }

  private key(sessionId: string): string {
    return `${this.keyPrefix}${sessionId}`;
  }

  private lockKey(sessionId: string): string {
    return `${this.lockPrefix}${sessionId}`;
  }
}

function redisKeyRoot(): string {
  const namespace = process.env.SESSION_REDIS_NAMESPACE?.trim();
  if (!namespace) {
    return KEY_ROOT;
  }
  if (!NAMESPACE_PATTERN.test(namespace)) {
    throw new Error("SESSION_REDIS_NAMESPACE has an invalid format.");
  }

  return `${KEY_ROOT}:${namespace}`;
}

async function acquireLock(
  client: RedisClientType,
  key: string,
  owner: string,
): Promise<void> {
  const deadline = Date.now() + LOCK_WAIT_MS;
  do {
    const acquired = await client.set(key, owner, {
      condition: "NX",
      expiration: { type: "PX", value: LOCK_TTL_MS },
    });
    if (acquired === "OK") {
      return;
    }

    await waitForRetry();
  } while (Date.now() < deadline);

  throw new Error("Timed out while coordinating the OAuth session refresh.");
}

async function releaseLock(
  client: RedisClientType,
  key: string,
  owner: string,
): Promise<void> {
  await client.eval(
    "if redis.call('get', KEYS[1]) == ARGV[1] then return redis.call('del', KEYS[1]) else return 0 end",
    { arguments: [owner], keys: [key] },
  );
}

async function waitForRetry(): Promise<void> {
  await new Promise((resolve) => setTimeout(resolve, 25));
}

async function getClient(): Promise<RedisClientType> {
  if (clientPromise) {
    return clientPromise;
  }

  const url = process.env.SESSION_REDIS_URL?.trim();
  if (!url) {
    throw new Error("SESSION_REDIS_URL is required for Redis sessions.");
  }

  const client = createClient({ url });
  client.on("error", (error: Error) => {
    console.error("Redis session connection failed.", { message: error.message });
  });
  clientPromise = client.connect().then(() => client as RedisClientType);

  return clientPromise;
}
