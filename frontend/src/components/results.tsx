import type { QuestionResults } from "@/lib/drupal/schemas";
import styles from "@/components/components.module.css";

type ResultsProps = Readonly<{ results: QuestionResults }>;

export function Results({ results }: ResultsProps) {
  return (
    <section aria-labelledby="results-title" className={styles.resultsPanel}>
      <div className={styles.resultsHeading}>
        <div>
          <p className="eyebrow">Resultado atualizado</p>
          <h2 id="results-title">Como as pessoas votaram</h2>
        </div>
        <p className={styles.totalVotes}>
          <strong>{results.total_votes}</strong>
          {results.total_votes === 1 ? " voto" : " votos"}
        </p>
      </div>
      <ol className={styles.resultsList}>
        {results.options.map((option) => (
          <li key={option.id}>
            <div className={styles.resultLabel}>
              <span>{option.title}</span>
              <strong>{formatPercentage(option.percentage)}</strong>
            </div>
            <progress
              aria-label={`${option.title}: ${formatVoteCount(option.votes)}, ${formatPercentage(option.percentage)}`}
              className={styles.progressTrack}
              max={100}
              value={option.percentage}
            />
            <small>{option.votes} {option.votes === 1 ? "voto" : "votos"}</small>
          </li>
        ))}
      </ol>
    </section>
  );
}

function formatPercentage(value: number): string {
  return `${new Intl.NumberFormat("pt-BR", { maximumFractionDigits: 1 }).format(value)}%`;
}

function formatVoteCount(value: number): string {
  return `${value} ${value === 1 ? "voto" : "votos"}`;
}
