import "server-only";

import { NextResponse } from "next/server";

import { AuthenticationRequiredError } from "@/lib/auth/errors";
import { DrupalApiError } from "@/lib/drupal/errors";
import { problemTypeSuffix, translateDrupalError } from "@/lib/drupal/error-messages";
import { BffRequestError, noStoreHeaders } from "@/lib/http/bff";

export function voteErrorResponse(error: unknown, requestId: string): NextResponse {
  if (error instanceof BffRequestError) {
    return jsonError(error.status, error.code, error.message, requestId);
  }

  if (error instanceof AuthenticationRequiredError) {
    return jsonError(
      401,
      "authentication-required",
      "Sua sessão expirou. Entre novamente para continuar.",
      requestId,
    );
  }

  if (error instanceof DrupalApiError) {
    const status = error.status >= 400 && error.status <= 599 ? error.status : 502;
    const code = problemTypeSuffix(error.problem?.type) ?? "drupal-error";
    return jsonError(status, code, translateDrupalError(error), error.requestId ?? requestId);
  }

  console.error("Unexpected vote BFF failure.", { requestId });
  return jsonError(
    500,
    "internal-error",
    "Não foi possível registrar seu voto. Tente novamente em instantes.",
    requestId,
  );
}

function jsonError(
  status: number,
  code: string,
  message: string,
  requestId: string,
): NextResponse {
  return NextResponse.json(
    { code, message, requestId },
    { headers: noStoreHeaders(requestId), status },
  );
}
