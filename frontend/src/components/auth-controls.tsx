import Link from "next/link";

import { hasActiveSession } from "@/lib/auth/authorization";
import styles from "@/components/components.module.css";

export async function AuthControls() {
  const authenticated = await hasActiveSession();
  if (!authenticated) {
    return (
      <Link className={styles.headerAction} href="/login">
        Entrar
      </Link>
    );
  }

  return (
    <form action="/api/auth/logout" method="post">
      <button className={styles.headerAction} type="submit">
        Sair
      </button>
    </form>
  );
}
