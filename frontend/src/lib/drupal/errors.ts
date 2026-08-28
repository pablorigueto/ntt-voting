import type { ProblemDetails } from "@/lib/drupal/schemas";

export class DrupalApiError extends Error {
  constructor(
    readonly status: number,
    readonly problem: ProblemDetails | null,
    readonly requestId: string | null,
  ) {
    super(problem?.detail ?? "Drupal API request failed.");
    this.name = "DrupalApiError";
  }

  hasType(type: string): boolean {
    return this.problem?.type.endsWith(`:${type}`) ?? false;
  }
}

export class DrupalContractError extends Error {
  constructor() {
    super("Drupal returned a response outside the documented API contract.");
    this.name = "DrupalContractError";
  }
}
