import { Suspense } from "react";

import { AuthControls } from "@/components/auth-controls";
import { Brand } from "@/components/brand";
import styles from "@/components/components.module.css";

export function SiteHeader() {
  return (
    <header className={styles.siteHeader}>
      <div className={styles.headerInner}>
        <Brand />
        <nav aria-label="Navegação principal" className={styles.headerNavigation}>
          <Suspense fallback={<span className={styles.authPlaceholder} aria-hidden="true" />}>
            <AuthControls />
          </Suspense>
        </nav>
      </div>
    </header>
  );
}
