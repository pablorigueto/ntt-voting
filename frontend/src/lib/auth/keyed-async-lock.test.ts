// @vitest-environment node

import { describe, expect, it } from "vitest";

import { KeyedAsyncLock } from "@/lib/auth/keyed-async-lock";

describe("KeyedAsyncLock", () => {
  it("serializes one key without blocking a different key", async () => {
    const lock = new KeyedAsyncLock();
    let activeForSameKey = 0;
    let maximumForSameKey = 0;
    let otherKeyRan = false;

    const sameKeyOperations = Array.from({ length: 8 }, () =>
      lock.runExclusive("same", async () => {
        activeForSameKey += 1;
        maximumForSameKey = Math.max(maximumForSameKey, activeForSameKey);
        await delay(2);
        activeForSameKey -= 1;
      }),
    );
    const otherKeyOperation = lock.runExclusive("other", async () => {
      otherKeyRan = true;
    });

    await Promise.all([...sameKeyOperations, otherKeyOperation]);

    expect(maximumForSameKey).toBe(1);
    expect(otherKeyRan).toBe(true);
  });
});

async function delay(milliseconds: number): Promise<void> {
  await new Promise((resolve) => setTimeout(resolve, milliseconds));
}
