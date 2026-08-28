import { PendingNavigationLink } from "@/components/pending-navigation-link";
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
      <PendingNavigationLink
        className={styles.cardLink}
        href={`/questions/${question.id}`}
        loadingDescription={question.accepting_votes
          ? "Carregando a pergunta e as alternativas."
          : "Carregando os detalhes da pergunta."
        }
        loadingTitle={question.accepting_votes
          ? "Abrindo a votação"
          : "Abrindo a pergunta"
        }
        pendingLabel={question.accepting_votes
          ? "Abrindo votação…"
          : "Abrindo pergunta…"
        }
      >
        {question.accepting_votes ? "Acessar votação" : "Ver pergunta"}{" "}
        <span aria-hidden="true">→</span>
      </PendingNavigationLink>
    </article>
  );
}
