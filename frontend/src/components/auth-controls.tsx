import { AuthLogoutForm, AuthRedirectLink } from "@/components/auth-actions";
import { hasActiveSession } from "@/lib/auth/authorization";
import styles from "@/components/components.module.css";

export async function AuthControls() {
  const authenticated = await hasActiveSession();
  if (!authenticated) {
    return (
      <AuthRedirectLink
        className={styles.headerAction}
        href="/login"
        loadingDescription="Aguarde enquanto verificamos o caminho seguro para sua conta."
        loadingTitle="Abrindo a autenticação"
        pendingLabel="Abrindo…"
      >
        Entrar
      </AuthRedirectLink>
    );
  }

  return <AuthLogoutForm />;
}
