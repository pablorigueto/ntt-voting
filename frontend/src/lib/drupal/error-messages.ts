import { DrupalApiError } from "@/lib/drupal/errors";

const PROBLEM_MESSAGES: Readonly<Record<string, string>> = {
  "access-denied": "Você não tem permissão para realizar esta ação.",
  "authentication-required": "Sua sessão expirou. Entre novamente para continuar.",
  "duplicate-vote": "Seu voto nesta pergunta já foi registrado.",
  "idempotency-conflict": "Este envio já foi processado com dados diferentes.",
  "invalid-option": "A opção selecionada não está mais disponível.",
  "not-found": "Esta pergunta não está mais disponível.",
  "rate-limit-exceeded": "Muitas tentativas foram feitas. Aguarde um instante e tente novamente.",
  "validation-failed": "Não foi possível validar o voto selecionado.",
  "voting-unavailable": "A votação está temporariamente indisponível.",
};

export function translateDrupalError(error: unknown): string {
  if (!(error instanceof DrupalApiError)) {
    return "Não foi possível concluir a operação. Tente novamente em instantes.";
  }

  const type = problemTypeSuffix(error.problem?.type);
  if (type && PROBLEM_MESSAGES[type]) {
    return PROBLEM_MESSAGES[type];
  }

  if (error.status >= 500) {
    return "O serviço de votação está temporariamente indisponível.";
  }

  return "Não foi possível concluir a operação. Revise os dados e tente novamente.";
}

export function problemTypeSuffix(type?: string): string | null {
  if (!type) {
    return null;
  }

  return type.split(":").at(-1) ?? null;
}
