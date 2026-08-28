import Link from "next/link";

import type { QuestionSummary } from "@/lib/drupal/schemas";
import styles from "@/components/components.module.css";

type QuestionCardProps = Readonly<{ question: QuestionSummary }>;

export function QuestionCard({ question }: QuestionCardProps) {
  return (
    <article className={styles.questionCard}>
      <div className={styles.questionCardTopline}>
        <span className={styles.questionIndex} aria-hidden="true">
          ?
        </span>
        <span className={styles.visibilityTag}>
          {question.accepting_votes
            ? question.show_results
              ? "Resultado após votar"
              : "Resultado reservado"
            : "Votação pausada"}
        </span>
      </div>
      <h2>{question.question}</h2>
      <p>
        {question.accepting_votes
          ? "Escolha uma alternativa e confirme seu voto de forma segura."
          : "A pergunta continua disponível para consulta, mas não aceita votos agora."}
      </p>
      <Link className={styles.cardLink} href={`/questions/${question.id}`}>
        {question.accepting_votes ? "Acessar votação" : "Ver pergunta"}{" "}
        <span aria-hidden="true">→</span>
      </Link>
    </article>
  );
}
