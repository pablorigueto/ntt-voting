import Link from "next/link";

import styles from "@/components/components.module.css";

export function Brand() {
  return (
    <Link className={styles.brand} href="/questions" aria-label="NTT DATA Votações - início">
      <span aria-hidden="true" className={styles.brandMark}>
        <span />
        <span />
        <span />
      </span>
      <span className={styles.brandName}>NTT DATA</span>
      <span className={styles.brandProduct}>Votações</span>
    </Link>
  );
}
