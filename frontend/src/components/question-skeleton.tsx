import styles from "@/components/components.module.css";

export function QuestionListSkeleton() {
  return (
    <div aria-hidden="true" className={styles.skeletonGrid}>
      {[0, 1, 2].map((item) => (
        <div className={styles.skeletonCard} key={item}>
          <span className={`${styles.skeletonLine} ${styles.skeletonShort}`} />
          <span className={`${styles.skeletonLine} ${styles.skeletonTitle}`} />
          <span className={styles.skeletonLine} />
          <span className={`${styles.skeletonLine} ${styles.skeletonAction}`} />
        </div>
      ))}
    </div>
  );
}

export function QuestionDetailSkeleton() {
  return (
    <div aria-hidden="true" className={styles.detailSkeleton}>
      <span className={`${styles.skeletonLine} ${styles.skeletonShort}`} />
      <span className={`${styles.skeletonLine} ${styles.skeletonHeading}`} />
      <div className={styles.skeletonOptions}>
        {[0, 1, 2].map((item) => (
          <span className={styles.skeletonOption} key={item} />
        ))}
      </div>
    </div>
  );
}
