import styles from "@/components/components.module.css";
import { QuestionDetailSkeleton } from "@/components/question-skeleton";

export default function QuestionLoading() {
  return (
    <div className="pageContainer pageSection">
      <p aria-live="polite" className={styles.routeLoadingStatus} role="status">
        Carregando a pergunta e as opções…
      </p>
      <QuestionDetailSkeleton />
    </div>
  );
}
