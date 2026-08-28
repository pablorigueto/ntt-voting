import styles from "@/app/page.module.css";
import { QuestionListSkeleton } from "@/components/question-skeleton";

export default function QuestionsLoading() {
  return (
    <div className={`${styles.questionsPage} pageContainer`}>
      <header className={styles.pageHero}>
        <div>
          <p className="eyebrow">Sua voz conta</p>
          <h1>Votações disponíveis</h1>
          <p aria-live="polite" role="status">
            Buscando as perguntas abertas para você.
          </p>
        </div>
      </header>
      <QuestionListSkeleton />
    </div>
  );
}
