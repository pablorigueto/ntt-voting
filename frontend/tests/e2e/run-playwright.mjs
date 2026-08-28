import { spawn } from "node:child_process";
import { fileURLToPath } from "node:url";

import {
  assertRedisIsReady,
  cleanRedisTestNamespace,
  configureRedisTestEnvironment,
} from "./redis-test-environment.mjs";

delete process.env.NO_COLOR;

const cli = fileURLToPath(
  new URL("../../node_modules/@playwright/test/cli.js", import.meta.url),
);
const redisEnvironment = configureRedisTestEnvironment();
let child;
let requestedSignal;
let exitCode = 1;

try {
  await assertRedisIsReady(redisEnvironment);
  child = spawn(process.execPath, [cli, "test", ...process.argv.slice(2)], {
    env: process.env,
    stdio: "inherit",
  });

  const signalHandlers = new Map();
  for (const signal of ["SIGINT", "SIGTERM"]) {
    const handler = () => {
      requestedSignal = signal;
      child?.kill(signal);
    };
    signalHandlers.set(signal, handler);
    process.once(signal, handler);
  }

  exitCode = await new Promise((resolve, reject) => {
    child.once("error", reject);
    child.once("exit", (code) => resolve(code ?? 1));
  });

  for (const [signal, handler] of signalHandlers) {
    process.removeListener(signal, handler);
  }
} catch (error) {
  console.error(error instanceof Error ? error.message : "Playwright failed to start.");
  exitCode = 1;
} finally {
  try {
    await cleanRedisTestNamespace(redisEnvironment);
  } catch (error) {
    console.error(
      error instanceof Error
        ? error.message
        : "The Redis test namespace cleanup failed.",
    );
    exitCode = 1;
  }
}

process.exitCode = requestedSignal ? 1 : exitCode;
