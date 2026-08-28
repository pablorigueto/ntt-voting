import Link from "next/link";

import styles from "@/components/components.module.css";

type StatePanelProps = Readonly<{
  actionHref?: string;
  actionLabel?: string;
  description: string;
  requestId?: string | null;
  title: string;
  tone?: "empty" | "error" | "success";
}>;

export function StatePanel({
  actionHref,
  actionLabel,
  description,
  requestId,
  title,
  tone = "empty",
}: StatePanelProps) {
  return (
    <section className={`${styles.statePanel} ${styles[`statePanel_${tone}`]}`} role={tone === "error" ? "alert" : "status"}>
      <span aria-hidden="true" className={styles.stateIcon}>
        {tone === "error" ? "!" : tone === "success" ? "✓" : "·"}
      </span>
      <div>
        <h2>{title}</h2>
        <p>{description}</p>
        {requestId ? <small>Referência: {requestId}</small> : null}
        {actionHref && actionLabel ? (
          <Link className="button buttonSecondary" href={actionHref}>
            {actionLabel}
          </Link>
        ) : null}
      </div>
    </section>
  );
}
