import type { Metadata } from "next";
import { redirect } from "next/navigation";

import styles from "@/app/page.module.css";
import { QuestionCard } from "@/components/question-card";
import { QuestionPagination } from "@/components/question-pagination";
import { StatePanel } from "@/components/state-panel";
import { requireSession } from "@/lib/auth/authorization";
import { AuthenticationRequiredError } from "@/lib/auth/errors";
import { getDrupalApiClient } from "@/lib/drupal/client";
import { DrupalApiError } from "@/lib/drupal/errors";
import { translateDrupalError } from "@/lib/drupal/error-messages";
import {
  isCanonicalQuestionPage,
  parseQuestionPage,
  questionPageCount,
  questionPageHref,
  questionPageOffset,
  QUESTIONS_PAGE_SIZE,
  type QuestionPageQuery,
} from "@/lib/drupal/question-pagination";
import type { QuestionCollection } from "@/lib/drupal/schemas";

export const metadata: Metadata = { title: "Votações disponíveis" };

type QuestionsLoadResult =
  | Readonly<{ kind: "authenticated-required" }>
  | Readonly<{ error: DrupalApiError; kind: "api-error" }>
  | Readonly<{ kind: "success"; questions: QuestionCollection }>;

type QuestionsPageProps = Readonly<{
  searchParams: Promise<{ page?: QuestionPageQuery }>;
}>;

export default async function QuestionsPage({ searchParams }: QuestionsPageProps) {
  const pageQuery = (await searchParams).page;
  const page = parseQuestionPage(pageQuery);
  if (!isCanonicalQuestionPage(pageQuery, page)) {
    redirect(questionPageHref(page));
  }

  const pageHref = questionPageHref(page);
  const sessionId = await requireSession(pageHref);
  const result = await loadQuestions(sessionId, page);
  if (result.kind === "authenticated-required") {
    redirect(`/login?returnTo=${encodeURIComponent(pageHref)}`);
  }

  if (result.kind === "api-error") {
    return (
      <div className="pageContainer pageSection">
        <StatePanel
          actionHref={pageHref}
          actionLabel="Tentar novamente"
          description={translateDrupalError(result.error)}
          requestId={result.error.requestId}
          title="Não foi possível carregar as votações"
          tone="error"
        />
      </div>
    );
  }

  const { questions } = result;
  const totalPages = questionPageCount(questions.meta.total);
  if (totalPages > 0 && page > totalPages) {
    redirect(questionPageHref(totalPages));
  }

  return (
    <div className={`${styles.questionsPage} pageContainer`}>
      <header className={styles.pageHero}>
        <div>
          <p className="eyebrow">Sua voz conta</p>
          <h1>Votações disponíveis</h1>
          <p>Selecione uma pergunta, conheça as opções e registre sua escolha.</p>
        </div>
        <div className={styles.questionCount} aria-label={`${questions.meta.total} votações disponíveis`}>
          <strong>{questions.meta.total}</strong>
          <span>{questions.meta.total === 1 ? "votação" : "votações"}</span>
        </div>
      </header>

      {!questions.data.every((question) => question.accepting_votes) && questions.data.length > 0 ? (
        <StatePanel
          description="As perguntas permanecem visíveis, mas novos votos estão temporariamente bloqueados."
          title="Votação pausada"
        />
      ) : null}

      {questions.data.length === 0 ? (
        <StatePanel
          description="Não há perguntas abertas para votação neste momento. Volte mais tarde."
          title="Nenhuma votação disponível"
        />
      ) : (
        <section aria-label="Lista de votações" className={styles.questionGrid}>
          {questions.data.map((question) => (
            <QuestionCard key={question.id} question={question} />
          ))}
        </section>
      )}

      <QuestionPagination currentPage={page} total={questions.meta.total} />
    </div>
  );
}

async function loadQuestions(
  sessionId: string,
  page: number,
): Promise<QuestionsLoadResult> {
  try {
    return {
      kind: "success",
      questions: await getDrupalApiClient().listQuestions(
        sessionId,
        questionPageOffset(page),
        QUESTIONS_PAGE_SIZE,
      ),
    };
  } catch (error) {
    if (error instanceof AuthenticationRequiredError) {
      return { kind: "authenticated-required" };
    }

    if (error instanceof DrupalApiError) {
      return { error, kind: "api-error" };
    }

    throw error;
  }
}
