import { createServer } from "node:http";

const questionId = "11111111-1111-4111-8111-111111111111";
const errorQuestionId = "22222222-2222-4222-8222-222222222222";
const hiddenQuestionId = "33333333-3333-4333-8333-333333333333";
const firstOptionId = "aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa";
const secondOptionId = "bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb";
const errorOptionId = "cccccccc-cccc-4ccc-8ccc-cccccccccccc";
const hiddenOptionId = "eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee";

let votes = new Map();
let idempotency = new Map();

const questions = [
  {
    accepting_votes: true,
    id: questionId,
    question: "Qual iniciativa deve receber prioridade?",
    show_results: true,
  },
  {
    accepting_votes: true,
    id: errorQuestionId,
    question: "Como o sistema responde a muitas tentativas?",
    show_results: false,
  },
  {
    accepting_votes: true,
    id: hiddenQuestionId,
    question: "Qual melhoria deve ser priorizada sem exibir resultados?",
    show_results: false,
  },
];

const details = new Map([
  [
    questionId,
    {
      ...questions[0],
      options: [
        {
          description: "Automatizar tarefas repetitivas e reduzir retrabalho.",
          id: firstOptionId,
          image: { alt: "Formas azuis representando automação", url: "http://127.0.0.1:4400/media/blue.png" },
          title: "Automação",
        },
        {
          description: "Evoluir a experiência digital das pessoas.",
          id: secondOptionId,
          image: null,
          title: "Experiência digital",
        },
      ],
    },
  ],
  [
    errorQuestionId,
    {
      ...questions[1],
      options: [
        {
          description: "Esta alternativa simula a proteção por limite de requisições.",
          id: errorOptionId,
          image: null,
          title: "Enviar voto",
        },
      ],
    },
  ],
  [
    hiddenQuestionId,
    {
      ...questions[2],
      options: [
        {
          description: "Uma alternativa válida com resultado oculto.",
          id: hiddenOptionId,
          image: null,
          title: "Melhorar observabilidade",
        },
      ],
    },
  ],
]);

const server = createServer(async (request, response) => {
  const url = new URL(request.url ?? "/", "http://127.0.0.1:4400");

  if (url.pathname === "/health") {
    return text(response, 200, "ok");
  }

  if (url.pathname === "/__reset" && request.method === "POST") {
    votes = new Map();
    idempotency = new Map();
    return json(response, 204, null);
  }

  if (url.pathname === "/oauth/authorize") {
    const callback = new URL(url.searchParams.get("redirect_uri") ?? "");
    callback.searchParams.set("code", "mock-authorization-code");
    callback.searchParams.set("state", url.searchParams.get("state") ?? "");
    response.writeHead(302, { Location: callback.toString() });
    return response.end();
  }

  if (url.pathname === "/oauth/token" && request.method === "POST") {
    await readBody(request);
    return json(response, 200, {
      access_token: "server-only-access-token",
      expires_in: 300,
      refresh_token: "server-only-refresh-token",
      scope: "nttdata_voting_api:read nttdata_voting_api:vote nttdata_voting_api:results",
      token_type: "Bearer",
    });
  }

  if (url.pathname === "/api/v1/questions" && request.method === "GET") {
    const offset = Number(url.searchParams.get("page[offset]") ?? 0);
    const limit = Number(url.searchParams.get("page[limit]") ?? 20);
    return apiJson(response, 200, {
      data: questions.slice(offset, offset + limit),
      meta: { limit, offset, total: questions.length },
    });
  }

  const detailMatch = url.pathname.match(/^\/api\/v1\/questions\/([^/]+)$/);
  if (detailMatch && request.method === "GET") {
    const detail = details.get(detailMatch[1]);
    return detail
      ? apiJson(response, 200, {
          data: {
            ...detail,
            can_vote: detail.accepting_votes && detail.options.length > 0 && !votes.has(detail.id),
            has_voted: votes.has(detail.id),
          },
        })
      : problem(response, 404, "not-found", "The requested resource was not found.");
  }

  const resultsMatch = url.pathname.match(/^\/api\/v1\/questions\/([^/]+)\/results$/);
  if (resultsMatch && request.method === "GET") {
    const recordedVote = votes.get(resultsMatch[1]);
    if (resultsMatch[1] !== questionId || !recordedVote) {
      return problem(response, 403, "access-denied", "Results are not available.");
    }

    return apiJson(response, 200, {
      data: {
        options: [
          { id: firstOptionId, percentage: recordedVote.optionId === firstOptionId ? 100 : 0, title: "Automação", votes: recordedVote.optionId === firstOptionId ? 1 : 0 },
          { id: secondOptionId, percentage: recordedVote.optionId === secondOptionId ? 100 : 0, title: "Experiência digital", votes: recordedVote.optionId === secondOptionId ? 1 : 0 },
        ],
        question_id: questionId,
        total_votes: 1,
      },
    });
  }

  const voteMatch = url.pathname.match(/^\/api\/v1\/questions\/([^/]+)\/votes$/);
  if (voteMatch && request.method === "POST") {
    if (voteMatch[1] === errorQuestionId) {
      return problem(response, 429, "rate-limit-exceeded", "Too many requests.");
    }

    const key = request.headers["idempotency-key"];
    const payload = JSON.parse(await readBody(request));
    const existing = typeof key === "string" ? idempotency.get(key) : null;
    if (existing) {
      return apiJson(response, 200, existing, { "Idempotency-Replayed": "true" });
    }

    if (votes.has(voteMatch[1])) {
      return problem(response, 409, "duplicate-vote", "You have already voted.");
    }

    votes.set(voteMatch[1], { optionId: payload.option_uuid });
    const document = {
      data: {
        created_at: new Date().toISOString(),
        id: "dddddddd-dddd-4ddd-8ddd-dddddddddddd",
        option_id: payload.option_uuid,
        question_id: voteMatch[1],
      },
    };
    if (typeof key === "string") {
      idempotency.set(key, document);
    }
    return apiJson(response, 201, document, { "Idempotency-Replayed": "false" });
  }

  if (url.pathname === "/media/blue.png") {
    const png = Buffer.from(
      "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=",
      "base64",
    );
    response.writeHead(200, { "Content-Length": png.length, "Content-Type": "image/png" });
    return response.end(png);
  }

  return problem(response, 404, "not-found", "Not found.");
});

server.listen(4400, "127.0.0.1");

function apiJson(response, status, body, extraHeaders = {}) {
  return json(response, status, body, {
    "Cache-Control": "no-store",
    "X-Request-ID": crypto.randomUUID(),
    ...extraHeaders,
  });
}

function json(response, status, body, extraHeaders = {}) {
  const content = body === null ? "" : JSON.stringify(body);
  response.writeHead(status, {
    "Content-Length": Buffer.byteLength(content),
    "Content-Type": "application/json",
    ...extraHeaders,
  });
  return response.end(content);
}

function problem(response, status, type, detail) {
  return json(response, status, {
    detail,
    instance: "/mock",
    status,
    title: "Mock problem",
    type: `urn:nttdata:voting:problem:${type}`,
  }, { "X-Request-ID": crypto.randomUUID() });
}

function text(response, status, body) {
  response.writeHead(status, { "Content-Type": "text/plain" });
  return response.end(body);
}

async function readBody(request) {
  const chunks = [];
  for await (const chunk of request) {
    chunks.push(chunk);
  }
  return Buffer.concat(chunks).toString("utf8");
}
