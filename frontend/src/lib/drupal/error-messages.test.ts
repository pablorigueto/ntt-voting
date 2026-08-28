import { describe, expect, it } from "vitest";

import { DrupalApiError } from "@/lib/drupal/errors";
import { translateDrupalError } from "@/lib/drupal/error-messages";

describe("translateDrupalError", () => {
  it("translates stable Problem Details types", () => {
    const error = new DrupalApiError(
      409,
      {
        detail: "You have already voted.",
        instance: "/api/v1/questions/example/votes",
        status: 409,
        title: "Conflict",
        type: "urn:nttdata:voting:problem:duplicate-vote",
      },
      "f52f9440-d20f-43c2-9564-e80412778a0c",
    );

    expect(translateDrupalError(error)).toBe("Seu voto nesta pergunta já foi registrado.");
  });

  it("does not expose an unknown server error detail", () => {
    const error = new DrupalApiError(
      500,
      {
        detail: "Sensitive stack trace",
        instance: "/api/v1/questions",
        status: 500,
        title: "Internal Server Error",
        type: "urn:nttdata:voting:problem:internal-error",
      },
      null,
    );

    expect(translateDrupalError(error)).toBe(
      "O serviço de votação está temporariamente indisponível.",
    );
  });
});
