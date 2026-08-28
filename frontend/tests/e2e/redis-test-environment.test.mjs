import assert from "node:assert/strict";
import { randomUUID } from "node:crypto";
import test from "node:test";

import { createClient } from "redis";

import {
  assertRedisIsReady,
  cleanRedisTestNamespace,
  configureRedisTestEnvironment,
} from "./redis-test-environment.mjs";

test("Redis cleanup is restricted to the generated E2E namespace", async () => {
  const environment = configureRedisTestEnvironment();
  await assertRedisIsReady(environment);

  const client = createClient({ url: environment.url });
  client.on("error", () => undefined);
  await client.connect();

  const ownedKey = `nttdata:voting:${environment.namespace}:session:fixture`;
  const unrelatedKey = `nttdata:voting:cleanup-canary-${randomUUID()}`;
  try {
    await client.set(ownedKey, "remove");
    await client.set(unrelatedKey, "preserve");

    await cleanRedisTestNamespace(environment);

    assert.equal(await client.get(ownedKey), null);
    assert.equal(await client.get(unrelatedKey), "preserve");
  } finally {
    await client.del([ownedKey, unrelatedKey]);
    await client.close();
  }
});

test("Redis cleanup rejects wildcard namespaces before connecting", async () => {
  await assert.rejects(
    cleanRedisTestNamespace({
      namespace: "*",
      url: "redis://127.0.0.1:1",
    }),
    /invalid Redis test namespace/,
  );
});
