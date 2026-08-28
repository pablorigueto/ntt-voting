import type { Metadata } from "next";
import { redirect } from "next/navigation";

import styles from "@/app/page.module.css";
import { AuthRedirectLink } from "@/components/auth-actions";
import { hasActiveSession } from "@/lib/auth/authorization";
import { isSafeReturnPath } from "@/lib/auth/return-path";

export const metadata: Metadata = { title: "Entrar" };

type LoginPageProps = Readonly<{
  searchParams: Promise<{ error?: string; returnTo?: string }>;
}>;

const ERROR_MESSAGES: Readonly<Record<string, string>> = {
  invalid_callback: "Não foi possível validar o retorno de autenticação. Tente novamente.",
  oauth_exchange: "O Drupal não concluiu a autenticação. Verifique sua conta e tente novamente.",
};

export default async function LoginPage({ searchParams }: LoginPageProps) {
  const query = await searchParams;
  const returnTo = isSafeReturnPath(query.returnTo) ? query.returnTo : "/questions";
  if (await hasActiveSession()) {
    redirect(returnTo);
  }

  const errorMessage = query.error ? ERROR_MESSAGES[query.error] : null;

  return (
    <div className={`${styles.loginPage} pageContainer`}>
      <section className={styles.loginCard} aria-labelledby="login-title">
        <div className={styles.loginAccent} aria-hidden="true" />
        <p className="eyebrow">Acesso protegido</p>
        <h1 id="login-title">Entre com sua conta Drupal</h1>
        <p className={styles.loginDescription}>
          Sua identidade garante a integridade da votação e impede votos duplicados.
          A senha é informada somente no ambiente Drupal.
        </p>

        {errorMessage ? <p className={styles.loginError} role="alert">{errorMessage}</p> : null}

        <AuthRedirectLink
          className="button buttonPrimary buttonFull"
          href={`/api/auth/login?returnTo=${encodeURIComponent(returnTo)}`}
          loadingDescription="Você será direcionado ao Drupal para informar suas credenciais."
          loadingTitle="Conectando com segurança"
          pendingLabel="Conectando…"
        >
          Continuar para o Drupal <span aria-hidden="true">→</span>
        </AuthRedirectLink>

        <div className={styles.securityNote}>
          <span aria-hidden="true">✓</span>
          <p>
            OAuth2 com PKCE. Tokens permanecem no servidor e nunca são expostos ao navegador.
          </p>
        </div>
      </section>
    </div>
  );
}
