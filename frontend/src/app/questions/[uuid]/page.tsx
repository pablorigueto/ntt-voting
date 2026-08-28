import type { Metadata } from "next";
import Link from "next/link";
import { notFound, redirect } from "next/navigation";
import { z } from "zod";

import styles from "@/app/page.module.css";
import { Results } from "@/components/results";
import { StatePanel } from "@/components/state-panel";
import { VoteForm } from "@/components/vote-form";
import { requireSession } from "@/lib/auth/authorization";
import { AuthenticationRequiredError } from "@/lib/auth/errors";
import { getDrupalApiClient } from "@/lib/drupal/client";
import { DrupalApiError } from "@/lib/drupal/errors";
import { translateDrupalError } from "@/lib/drupal/error-messages";
import type { QuestionDetail, QuestionResults } from "@/lib/drupal/schemas";

const uuidSchema = z.string().uuid();

export const metadata: Metadata = { title: "Votar" };

type QuestionPageProps = Readonly<{ params: Promise<{ uuid: string }> }>;

type QuestionLoadResult =
  | Readonly<{ kind: "authentication-required" }>
  | Readonly<{ error: DrupalApiError; kind: "api-error" }>
  | Readonly<{ kind: "not-found" }>
  | Readonly<{
      kind: "success";
      question: QuestionDetail;
      results: QuestionResults | null;
    }>;

export default async function QuestionPage({ params }: QuestionPageProps) {
  const { uuid } = await params;
  if (!uuidSchema.safeParse(uuid).success) {
    notFound();
  }

  const sessionId = await requireSession(`/questions/${uuid}`);
  const result = await loadQuestion(sessionId, uuid);
  if (result.kind === "authentication-required") {
    redirect(`/login?returnTo=${encodeURIComponent(`/questions/${uuid}`)}`);
  }

  if (result.kind === "not-found") {
    notFound();
  }

  if (result.kind === "api-error") {
    return (
      <div className="pageContainer pageSection">
        <StatePanel
          actionHref="/questions"
          actionLabel="Voltar às votações"
          description={translateDrupalError(result.error)}
          requestId={result.error.requestId}
          title="Não foi possível carregar esta pergunta"
          tone="error"
        />
      </div>
    );
  }

  const { question, results } = result;
  return (
    <div className={`${styles.questionPage} pageContainer`}>
        <nav aria-label="Navegação estrutural" className={styles.breadcrumb}>
          <Link href="/questions">Votações</Link>
          <span aria-hidden="true">/</span>
          <span aria-current="page">Pergunta</span>
        </nav>

        <header className={styles.questionHero}>
          <p className="eyebrow">Pergunta em votação</p>
          <h1>{question.question}</h1>
          <p>
            {question.show_results
              ? "O resultado será apresentado depois que seu voto for confirmado."
              : "O resultado desta pergunta não será exibido após o voto."}
          </p>
        </header>

        {question.has_voted ? (
          <>
            <StatePanel
              description="Seu voto nesta pergunta já está registrado."
              title="Obrigado por participar"
              tone="success"
            />
            {results ? <Results results={results} /> : null}
          </>
        ) : !question.accepting_votes ? (
          <StatePanel
            actionHref="/questions"
            actionLabel="Voltar às votações"
            description="Novos votos estão temporariamente bloqueados. Sua sessão e as perguntas continuam disponíveis."
            title="Votação pausada"
          />
        ) : question.options.length === 0 ? (
          <StatePanel
            description="Esta pergunta ainda não possui alternativas disponíveis."
            title="Não há opções para votar"
          />
        ) : !question.can_vote ? (
          <StatePanel
            actionHref="/questions"
            actionLabel="Voltar às votações"
            description="Sua sessão atual não possui autorização para registrar votos nesta pergunta."
            title="Voto não autorizado"
          />
        ) : (
          <VoteForm
            options={question.options}
            questionId={question.id}
            showResults={question.show_results}
          />
        )}
    </div>
  );
}

async function loadQuestion(sessionId: string, uuid: string): Promise<QuestionLoadResult> {
  try {
    const api = getDrupalApiClient();
    const question = await api.getQuestion(sessionId, uuid);
    const results = question.has_voted && question.show_results
      ? await api.getResults(sessionId, uuid)
      : null;

    return { kind: "success", question, results };
  } catch (error) {
    if (error instanceof AuthenticationRequiredError) {
      return { kind: "authentication-required" };
    }

    if (error instanceof DrupalApiError && error.status === 404) {
      return { kind: "not-found" };
    }

    if (error instanceof DrupalApiError) {
      return { error, kind: "api-error" };
    }

    throw error;
  }
}
