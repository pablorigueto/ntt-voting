import { describe, expect, it } from "vitest";

import { isSafeReturnPath } from "@/lib/auth/return-path";

describe("isSafeReturnPath", () => {
  it.each(["/questions", "/questions/id?tab=results", "/login#content"])(
    "accepts an application-relative path: %s",
    (path) => {
      expect(isSafeReturnPath(path)).toBe(true);
    },
  );

  it.each([null, undefined, "", "questions", "https://attacker.test", "//attacker.test", "/\\attacker.test"])(
    "rejects a path that can leave the application: %s",
    (path) => {
      expect(isSafeReturnPath(path)).toBe(false);
    },
  );
});
