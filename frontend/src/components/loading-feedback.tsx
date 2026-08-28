import type { Ref } from "react";

import styles from "@/components/components.module.css";

export type LoadingFeedbackProps = Readonly<{
  containerRef?: Ref<HTMLDivElement>;
  description: string;
  presentation?: "overlay" | "page";
  requestId?: string;
  title: string;
}>;

export function LoadingFeedback({
  containerRef,
  description,
  presentation = "overlay",
  requestId,
  title,
}: LoadingFeedbackProps) {
  const containerClass = presentation === "page"
    ? styles.loadingPage
    : styles.loadingOverlay;

  return (
    <div
      aria-atomic="true"
      aria-label={title}
      aria-live="polite"
      className={containerClass}
      ref={containerRef}
      role="status"
      tabIndex={presentation === "overlay" ? -1 : undefined}
    >
      <div className={styles.loadingPanel}>
        <span aria-hidden="true" className={styles.loadingSpinner} />
        <div className={styles.loadingContent}>
          <strong>{title}</strong>
          <p>{description}</p>
          {requestId ? <small>Referência: {requestId}</small> : null}
        </div>
      </div>
    </div>
  );
}
