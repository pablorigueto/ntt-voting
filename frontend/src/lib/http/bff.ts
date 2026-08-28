import "server-only";

import type { NextRequest } from "next/server";
import { z } from "zod";

import { getAuthConfig } from "@/lib/auth/config";

const MAX_JSON_BYTES = 1_024;

const idempotencyKeySchema = z
  .string()
  .min(8)
  .max(64)
  .regex(/^[\x21-\x7e]+$/);

export class BffRequestError extends Error {
  constructor(
    readonly status: number,
    readonly code: string,
    message: string,
  ) {
    super(message);
    this.name = "BffRequestError";
  }
}

export function assertSameOrigin(request: NextRequest): void {
  const origin = request.headers.get("Origin");
  if (origin === getAuthConfig().appUrl) {
    return;
  }

  throw new BffRequestError(403, "invalid-origin", "A origem da requisição não é permitida.");
}

export function readIdempotencyKey(request: NextRequest): string {
  const parsed = idempotencyKeySchema.safeParse(request.headers.get("Idempotency-Key"));
  if (parsed.success) {
    return parsed.data;
  }

  throw new BffRequestError(
    422,
    "invalid-idempotency-key",
    "A chave de segurança do envio é inválida.",
  );
}

export async function readJsonObject(request: NextRequest): Promise<unknown> {
  const contentType = request.headers.get("Content-Type")?.toLowerCase() ?? "";
  if (!contentType.startsWith("application/json")) {
    throw new BffRequestError(415, "unsupported-media-type", "Envie os dados como JSON.");
  }

  const contentLength = Number(request.headers.get("Content-Length") ?? "0");
  if (Number.isFinite(contentLength) && contentLength > MAX_JSON_BYTES) {
    throw new BffRequestError(413, "payload-too-large", "O conteúdo enviado é muito grande.");
  }

  try {
    const content = await readBoundedContent(request);
    return JSON.parse(content) as unknown;
  } catch (error) {
    if (error instanceof BffRequestError) {
      throw error;
    }

    throw new BffRequestError(400, "invalid-json", "O conteúdo enviado não é um JSON válido.");
  }
}

async function readBoundedContent(request: NextRequest): Promise<string> {
  if (!request.body) {
    return "";
  }

  const reader = request.body.getReader();
  const decoder = new TextDecoder("utf-8", { fatal: true });
  let bytesRead = 0;
  let content = "";
  try {
    while (true) {
      const chunk = await reader.read();
      if (chunk.done) {
        return content + decoder.decode();
      }

      bytesRead += chunk.value.byteLength;
      if (bytesRead > MAX_JSON_BYTES) {
        await reader.cancel();
        throw new BffRequestError(
          413,
          "payload-too-large",
          "O conteúdo enviado é muito grande.",
        );
      }
      content += decoder.decode(chunk.value, { stream: true });
    }
  } finally {
    reader.releaseLock();
  }
}

export function noStoreHeaders(requestId: string): HeadersInit {
  return {
    "Cache-Control": "no-store, private",
    "Content-Type": "application/json; charset=utf-8",
    "X-Request-ID": requestId,
  };
}
