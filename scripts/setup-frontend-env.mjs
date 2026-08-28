import { randomBytes } from "node:crypto";
import { readFile, writeFile } from "node:fs/promises";
import { fileURLToPath } from "node:url";
import path from "node:path";

const repositoryRoot = path.resolve(
  path.dirname(fileURLToPath(import.meta.url)),
  "..",
);
const examplePath = path.join(repositoryRoot, "frontend", ".env.example");
const targetPath = path.join(repositoryRoot, "frontend", ".env.local");
const placeholder = "replace-with-at-least-32-random-characters";

async function readTarget() {
  try {
    return await readFile(targetPath, "utf8");
  } catch (error) {
    if (error?.code === "ENOENT") {
      return null;
    }

    throw error;
  }
}

function readSessionSecret(contents) {
  const match = contents.match(/^SESSION_SECRET=(.*)$/m);
  return match?.[1]?.trim() ?? "";
}

function hasValidSecret(contents) {
  const secret = readSessionSecret(contents);
  return secret.length >= 32 && secret !== placeholder;
}

function withGeneratedSecret(contents) {
  const secret = randomBytes(48).toString("base64url");
  return contents.replace(/^SESSION_SECRET=.*$/m, `SESSION_SECRET=${secret}`);
}

async function setupEnvironment() {
  const current = await readTarget();
  if (current !== null && hasValidSecret(current)) {
    process.stdout.write("frontend/.env.local is already configured.\n");
    return;
  }

  if (current !== null && readSessionSecret(current) !== placeholder) {
    throw new Error(
      "frontend/.env.local has an invalid custom SESSION_SECRET; use at least 32 characters.",
    );
  }

  const template = current ?? (await readFile(examplePath, "utf8"));
  await writeFile(targetPath, withGeneratedSecret(template), {
    encoding: "utf8",
    mode: 0o600,
  });
  process.stdout.write("frontend/.env.local was configured with a random secret.\n");
}

await setupEnvironment();
