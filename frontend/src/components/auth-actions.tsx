"use client";

import type { FormEvent, MouseEvent, ReactNode } from "react";

import styles from "@/components/components.module.css";
import { LoadingOverlay } from "@/components/loading-overlay";
import {
  isPlainPrimaryClick,
  runAfterPendingStatePaint,
  usePendingActionState,
} from "@/components/pending-action-state";

type AuthRedirectLinkProps = Readonly<{
  children: ReactNode;
  className?: string;
  href: string;
  loadingDescription: string;
  loadingTitle: string;
  pendingLabel: string;
}>;

export function AuthRedirectLink({
  children,
  className,
  href,
  loadingDescription,
  loadingTitle,
  pendingLabel,
}: AuthRedirectLinkProps) {
  const { pending, start } = usePendingActionState();

  function handleClick(event: MouseEvent<HTMLAnchorElement>) {
    if (!isPlainPrimaryClick(event)) {
      return;
    }

    event.preventDefault();
    if (!start()) {
      return;
    }

    runAfterPendingStatePaint(() => window.location.assign(href));
  }

  return (
    <>
      <a
        aria-busy={pending}
        aria-disabled={pending}
        className={className}
        href={href}
        onClick={handleClick}
        onKeyDown={(event) => {
          if (pending && (event.key === "Enter" || event.key === " ")) {
            event.preventDefault();
          }
        }}
      >
        {pending ? (
          <>
            <span aria-hidden="true" className={styles.spinner} />
            {pendingLabel}
          </>
        ) : children}
      </a>
      {pending ? (
        <LoadingOverlay
          description={loadingDescription}
          title={loadingTitle}
        />
      ) : null}
    </>
  );
}

export function AuthLogoutForm() {
  const { pending, start } = usePendingActionState();

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!start()) {
      return;
    }

    const form = event.currentTarget;
    runAfterPendingStatePaint(() => form.submit());
  }

  return (
    <form
      action="/api/auth/logout"
      aria-busy={pending}
      method="post"
      onSubmit={handleSubmit}
    >
      <button className={styles.headerAction} disabled={pending} type="submit">
        {pending ? (
          <>
            <span aria-hidden="true" className={styles.spinner} />
            Saindo…
          </>
        ) : "Sair"}
      </button>
      {pending ? (
        <LoadingOverlay
          description="Estamos revogando os tokens e protegendo o encerramento da sua sessão."
          title="Encerrando sua sessão"
        />
      ) : null}
    </form>
  );
}
