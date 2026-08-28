import "server-only";

const DEFAULT_SCOPES = [
  "nttdata_voting_api:read",
  "nttdata_voting_api:vote",
  "nttdata_voting_api:results",
];

export type AuthConfig = Readonly<{
  appUrl: string;
  clientId: string;
  drupalInternalUrl: string;
  drupalPublicUrl: string;
  scopes: readonly string[];
  sessionTtlSeconds: number;
}>;

export function getAuthConfig(): AuthConfig {
  return {
    appUrl: readUrl("APP_URL"),
    clientId: readRequired("OAUTH_CLIENT_ID"),
    drupalInternalUrl: readUrl("DRUPAL_INTERNAL_URL"),
    drupalPublicUrl: readUrl("DRUPAL_PUBLIC_URL"),
    scopes: readScopes(),
    sessionTtlSeconds: readPositiveInteger("SESSION_TTL_SECONDS", 1_209_600),
  };
}

export function getSessionSecret(): Uint8Array {
  const secret = readRequired("SESSION_SECRET");
  if (secret.length < 32) {
    throw new Error("SESSION_SECRET must contain at least 32 characters.");
  }

  return new TextEncoder().encode(secret);
}

function readRequired(name: string): string {
  const value = process.env[name]?.trim();
  if (!value) {
    throw new Error(`${name} is required.`);
  }

  return value;
}

function readUrl(name: string): string {
  const value = readRequired(name);
  const url = new URL(value);

  return url.toString().replace(/\/$/, "");
}

function readScopes(): readonly string[] {
  const configured = process.env.OAUTH_SCOPES?.trim();
  if (!configured) {
    return DEFAULT_SCOPES;
  }

  const scopes = configured.split(/\s+/).filter(Boolean);
  if (scopes.length === 0) {
    throw new Error("OAUTH_SCOPES must contain at least one scope.");
  }

  return scopes;
}

function readPositiveInteger(name: string, fallback: number): number {
  const rawValue = process.env[name];
  if (!rawValue) {
    return fallback;
  }

  const value = Number.parseInt(rawValue, 10);
  if (!Number.isInteger(value) || value <= 0) {
    throw new Error(`${name} must be a positive integer.`);
  }

  return value;
}
