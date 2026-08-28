const SAFE_ORIGIN = "https://return-path.invalid";

export function isSafeReturnPath(value: string | null | undefined): value is string {
  if (!value?.startsWith("/") || value.startsWith("//")) {
    return false;
  }

  try {
    return new URL(value, SAFE_ORIGIN).origin === SAFE_ORIGIN;
  } catch {
    return false;
  }
}
