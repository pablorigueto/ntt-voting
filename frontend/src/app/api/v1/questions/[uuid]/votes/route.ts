import { NextRequest, NextResponse } from "next/server";
import { z } from "zod";

import { decodeSessionCookie, SESSION_COOKIE_NAME } from "@/lib/auth/cookies";
import { AuthenticationRequiredError } from "@/lib/auth/errors";
import { getDrupalApiClient } from "@/lib/drupal/client";
import {
  assertSameOrigin,
  BffRequestError,
  noStoreHeaders,
  readIdempotencyKey,
  readJsonObject,
} from "@/lib/http/bff";
import { voteErrorResponse } from "@/lib/http/vote-response";

const pathSchema = z.object({ uuid: z.string().uuid() });
const voteSchema = z.object({ option_uuid: z.string().uuid() }).strict();

export const runtime = "nodejs";

export async function POST(
  request: NextRequest,
  context: { params: Promise<{ uuid: string }> },
): Promise<NextResponse> {
  const requestId = crypto.randomUUID();

  try {
    assertSameOrigin(request);
    const path = pathSchema.safeParse(await context.params);
    if (!path.success) {
      throw new BffRequestError(404, "not-found", "A pergunta informada é inválida.");
    }

    const sessionId = await decodeSessionCookie(
      request.cookies.get(SESSION_COOKIE_NAME)?.value,
    );
    if (!sessionId) {
      throw new AuthenticationRequiredError();
    }

    const vote = voteSchema.safeParse(await readJsonObject(request));
    if (!vote.success) {
      throw new BffRequestError(422, "validation-failed", "Selecione uma opção válida.");
    }

    const result = await getDrupalApiClient().castVote(
      sessionId,
      path.data.uuid,
      vote.data.option_uuid,
      readIdempotencyKey(request),
    );
    const responseRequestId = result.requestId ?? requestId;
    return NextResponse.json(
      {
        data: result.data.data,
        message: result.replayed
          ? "Seu voto já estava confirmado."
          : "Voto registrado com sucesso.",
        replayed: result.replayed,
        requestId: responseRequestId,
      },
      {
        headers: {
          ...noStoreHeaders(responseRequestId),
          "Idempotency-Replayed": String(result.replayed),
        },
        status: result.status,
      },
    );
  } catch (error) {
    return voteErrorResponse(error, requestId);
  }
}
