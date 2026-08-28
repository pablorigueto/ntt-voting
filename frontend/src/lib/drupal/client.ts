import "server-only";

import type { ZodType } from "zod";

import { getAuthConfig } from "@/lib/auth/config";
import { getSessionService } from "@/lib/auth/session-service";
import { DrupalApiError, DrupalContractError } from "@/lib/drupal/errors";
import {
  problemDetailsSchema,
  questionCollectionSchema,
  questionDetailDocumentSchema,
  questionResultsSchema,
  voteDocumentSchema,
  type QuestionCollection,
  type QuestionDetail,
  type QuestionResults,
  type VoteDocument,
} from "@/lib/drupal/schemas";

type ApiResponse<T> = Readonly<{
  data: T;
  replayed: boolean;
  requestId: string | null;
  status: number;
}>;

type RequestOptions = Readonly<{
  body?: string;
  idempotencyKey?: string;
  method?: "GET" | "POST";
}>;

type AccessTokenProvider = Readonly<{
  getAccessToken(sessionId: string): Promise<string>;
  refreshAfterRejection(sessionId: string, rejectedAccessToken: string): Promise<string>;
}>;

type SentRequest = Readonly<{
  accessToken: string;
  response: Response;
}>;

export class DrupalApiClient {
  constructor(
    private readonly sessions: AccessTokenProvider,
    private readonly baseUrl: string,
    private readonly publicUrl: string,
  ) {}

  async listQuestions(
    sessionId: string,
    offset: number,
    limit: number,
  ): Promise<QuestionCollection> {
    const query = new URLSearchParams({
      "page[limit]": String(limit),
      "page[offset]": String(offset),
    });
    const response = await this.request(
      sessionId,
      `/api/v1/questions?${query}`,
      questionCollectionSchema,
    );
    return response.data;
  }

  async getQuestion(sessionId: string, uuid: string): Promise<QuestionDetail> {
    const response = await this.request(
      sessionId,
      `/api/v1/questions/${encodeURIComponent(uuid)}`,
      questionDetailDocumentSchema,
    );
    return this.withPublicImageUrls(response.data.data);
  }

  async getResults(sessionId: string, uuid: string): Promise<QuestionResults> {
    const response = await this.request(
      sessionId,
      `/api/v1/questions/${encodeURIComponent(uuid)}/results`,
      questionResultsSchema,
    );
    return response.data.data;
  }

  async castVote(
    sessionId: string,
    questionUuid: string,
    optionUuid: string,
    idempotencyKey: string,
  ): Promise<ApiResponse<VoteDocument>> {
    return this.request(
      sessionId,
      `/api/v1/questions/${encodeURIComponent(questionUuid)}/votes`,
      voteDocumentSchema,
      {
        body: JSON.stringify({ option_uuid: optionUuid }),
        idempotencyKey,
        method: "POST",
      },
    );
  }

  private async request<T>(
    sessionId: string,
    path: string,
    schema: ZodType<T>,
    options: RequestOptions = {},
  ): Promise<ApiResponse<T>> {
    let attempt = await this.send(sessionId, path, options);
    if (attempt.response.status === 401) {
      const refreshedToken = await this.sessions.refreshAfterRejection(
        sessionId,
        attempt.accessToken,
      );
      attempt = {
        accessToken: refreshedToken,
        response: await this.sendWithAccessToken(path, options, refreshedToken),
      };
    }

    const { response } = attempt;
    const payload: unknown = await response.json().catch(() => null);
    if (!response.ok) {
      const problem = problemDetailsSchema.safeParse(payload);
      throw new DrupalApiError(
        response.status,
        problem.success ? problem.data : null,
        response.headers.get("X-Request-ID"),
      );
    }

    const parsed = schema.safeParse(payload);
    if (!parsed.success) {
      throw new DrupalContractError();
    }

    return {
      data: parsed.data,
      replayed: response.headers.get("Idempotency-Replayed") === "true",
      requestId: response.headers.get("X-Request-ID"),
      status: response.status,
    };
  }

  private async send(
    sessionId: string,
    path: string,
    options: RequestOptions,
  ): Promise<SentRequest> {
    const accessToken = await this.sessions.getAccessToken(sessionId);
    return {
      accessToken,
      response: await this.sendWithAccessToken(path, options, accessToken),
    };
  }

  private async sendWithAccessToken(
    path: string,
    options: RequestOptions,
    accessToken: string,
  ): Promise<Response> {
    const headers = new Headers({
      Accept: "application/json",
      Authorization: `Bearer ${accessToken}`,
      "X-Request-ID": crypto.randomUUID(),
    });
    if (options.body) {
      headers.set("Content-Type", "application/json");
    }
    if (options.idempotencyKey) {
      headers.set("Idempotency-Key", options.idempotencyKey);
    }

    return fetch(`${this.baseUrl}${path}`, {
      body: options.body,
      cache: "no-store",
      headers,
      method: options.method ?? "GET",
      signal: AbortSignal.timeout(8_000),
    });
  }

  private withPublicImageUrls(question: QuestionDetail): QuestionDetail {
    return {
      ...question,
      options: question.options.map((option) => ({
        ...option,
        image: option.image
          ? { ...option.image, url: this.toPublicUrl(option.image.url) }
          : null,
      })),
    };
  }

  private toPublicUrl(resourceUrl: string): string {
    const resource = new URL(resourceUrl);
    if (resource.origin !== new URL(this.baseUrl).origin) {
      return resourceUrl;
    }

    return new URL(`${resource.pathname}${resource.search}`, this.publicUrl).toString();
  }
}

let client: DrupalApiClient | undefined;

export function getDrupalApiClient(): DrupalApiClient {
  const config = getAuthConfig();
  client ??= new DrupalApiClient(
    getSessionService(),
    config.drupalInternalUrl,
    config.drupalPublicUrl,
  );
  return client;
}
