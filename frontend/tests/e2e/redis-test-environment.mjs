import { randomUUID } from "node:crypto";

import { createClient } from "redis";

const KEY_ROOT = "nttdata:voting";
const NAMESPACE_PATTERN = /^e2e-[0-9a-f]{8}-[0-9a-f-]{27}$/;

export function configureRedisTestEnvironment() {
  const namespace = `e2e-${randomUUID()}`;
  const url = resolveRedisUrl();

  process.env.SESSION_REDIS_NAMESPACE = namespace;
  process.env.SESSION_REDIS_URL = url;
  process.env.SESSION_STORE_DRIVER = "redis";

  return { namespace, url };
}

export async function assertRedisIsReady(environment) {
  await withRedisClient(environment.url, async (client) => {
    const response = await client.ping();
    if (response !== "PONG") {
      throw new Error("The Redis test service returned an unexpected PING response.");
    }
  });
}

export async function cleanRedisTestNamespace(environment) {
  const pattern = namespacePattern(environment.namespace);

  await withRedisClient(environment.url, async (client) => {
    await deleteMatchingKeys(client, pattern);
    const remaining = await matchingKeyCount(client, pattern);
    if (remaining !== 0) {
      throw new Error("The isolated Redis test namespace could not be cleaned.");
    }
  });
}

function resolveRedisUrl() {
  const configured = process.env.SESSION_REDIS_URL?.trim();
  if (configured) {
    return configured;
  }

  return process.env.LANDO === "ON"
    ? "redis://redis:6379"
    : "redis://127.0.0.1:6379";
}

function namespacePattern(namespace) {
  if (!NAMESPACE_PATTERN.test(namespace)) {
    throw new Error("Refusing to clean an invalid Redis test namespace.");
  }

  return `${KEY_ROOT}:${namespace}:*`;
}

async function deleteMatchingKeys(client, pattern) {
  for await (const keys of client.scanIterator({
    COUNT: 100,
    MATCH: pattern,
  })) {
    if (keys.length > 0) {
      await client.unlink(keys);
    }
  }
}

async function matchingKeyCount(client, pattern) {
  let count = 0;
  for await (const keys of client.scanIterator({
    COUNT: 100,
    MATCH: pattern,
  })) {
    count += keys.length;
  }

  return count;
}

async function withRedisClient(url, operation) {
  const client = createClient({
    socket: {
      connectTimeout: 5_000,
      reconnectStrategy: false,
    },
    url,
  });
  client.on("error", () => undefined);

  try {
    await client.connect();
    await operation(client);
  } finally {
    if (client.isOpen) {
      await client.close();
    }
  }
}
