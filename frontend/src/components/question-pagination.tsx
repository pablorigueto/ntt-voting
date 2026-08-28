import Link from "next/link";

import styles from "@/app/page.module.css";
import {
  questionPageCount,
  questionPageHref,
  QUESTIONS_PAGE_SIZE,
} from "@/lib/drupal/question-pagination";

type QuestionPaginationProps = Readonly<{
  currentPage: number;
  total: number;
}>;

export function QuestionPagination({
  currentPage,
  total,
}: QuestionPaginationProps) {
  const totalPages = questionPageCount(total);
  if (totalPages <= 1) {
    return null;
  }

  const firstItem = (currentPage - 1) * QUESTIONS_PAGE_SIZE + 1;
  const lastItem = Math.min(currentPage * QUESTIONS_PAGE_SIZE, total);

  return (
    <nav aria-label="Paginação das votações" className={styles.pagination}>
      {currentPage > 1 ? (
        <Link href={questionPageHref(currentPage - 1)} rel="prev">
          Anterior
        </Link>
      ) : (
        <span aria-disabled="true">Anterior</span>
      )}
      <p aria-live="polite">
        <strong>
          {firstItem}–{lastItem}
        </strong>{" "}
        de {total} · página {currentPage} de {totalPages}
      </p>
      {currentPage < totalPages ? (
        <Link href={questionPageHref(currentPage + 1)} rel="next">
          Próxima
        </Link>
      ) : (
        <span aria-disabled="true">Próxima</span>
      )}
    </nav>
  );
}
