"use client";

import Image from "next/image";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { FormEvent, useRef, useState } from "react";

import styles from "@/components/components.module.css";
import { LoadingOverlay } from "@/components/loading-overlay";
import type { QuestionOption } from "@/lib/drupal/schemas";
import { voteFailureSchema, voteSuccessSchema } from "@/lib/http/client-schemas";

type VoteFormProps = Readonly<{
  options: readonly QuestionOption[];
  questionId: string;
  showResults: boolean;
}>;

type SubmissionState = Readonly<{
  kind: "error" | "idle" | "pending" | "success";
  message?: string;
  requestId?: string;
}>;

type IdempotentAttempt = Readonly<{ key: string; optionId: string }>;

const INITIAL_STATE: SubmissionState = { kind: "idle" };

export function VoteForm({ options, questionId, showResults }: VoteFormProps) {
  const router = useRouter();
  const submissionLock = useRef(false);
  const attempt = useRef<IdempotentAttempt | null>(null);
  const [selectedOption, setSelectedOption] = useState("");
  const [state, setState] = useState<SubmissionState>(INITIAL_STATE);
  const busy = state.kind === "pending" || state.kind === "success";

  async function submitVote(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submissionLock.current) {
      return;
    }

    if (!selectedOption) {
      setState({ kind: "error", message: "Selecione uma opção antes de confirmar." });
      return;
    }

    submissionLock.current = true;
    setState({ kind: "pending", message: "Registrando seu voto…" });
    let succeeded = false;

    try {
      const response = await fetch(`/api/v1/questions/${questionId}/votes`, {
        body: JSON.stringify({ option_uuid: selectedOption }),
        headers: {
          "Content-Type": "application/json",
          "Idempotency-Key": idempotencyKeyFor(selectedOption, attempt),
        },
        method: "POST",
      });
      const payload: unknown = await response.json().catch(() => null);
      if (!response.ok) {
        const failure = voteFailureSchema.safeParse(payload);
        setState({
          kind: "error",
          message: failure.success
            ? failure.data.message
            : "Não foi possível registrar seu voto. Tente novamente.",
          requestId: failure.success ? failure.data.requestId : undefined,
        });
        return;
      }

      const success = voteSuccessSchema.safeParse(payload);
      if (!success.success) {
        setState({
          kind: "error",
          message: "O voto foi enviado, mas a confirmação recebida é inválida.",
        });
        return;
      }

      setState({
        kind: "success",
        message: showResults
          ? `${success.data.message} Atualizando o resultado…`
          : `${success.data.message} Finalizando a atualização da pergunta…`,
        requestId: success.data.requestId,
      });
      succeeded = true;
      router.refresh();
    } catch {
      setState({
        kind: "error",
        message: "A conexão foi interrompida. Tente novamente com segurança.",
      });
    } finally {
      if (!succeeded) {
        submissionLock.current = false;
      }
    }
  }

  function selectOption(optionId: string) {
    if (optionId !== selectedOption) {
      attempt.current = null;
    }
    setSelectedOption(optionId);
    if (state.kind === "error") {
      setState(INITIAL_STATE);
    }
  }

  return (
    <form
      aria-busy={busy}
      aria-label="Formulário de votação"
      className={styles.voteForm}
      onSubmit={submitVote}
    >
      <fieldset disabled={busy}>
        <legend>Escolha uma opção</legend>
        <p className={styles.fieldHint}>Você poderá votar apenas uma vez nesta pergunta.</p>
        <div className={styles.optionGrid}>
          {options.map((option) => (
            <label className={styles.optionCard} key={option.id}>
              <input
                checked={selectedOption === option.id}
                name="option_uuid"
                onChange={() => selectOption(option.id)}
                type="radio"
                value={option.id}
              />
              <span className={styles.optionVisual}>
                {option.image ? (
                  <Image
                    alt={option.image.alt}
                    fill
                    sizes="(max-width: 720px) 100vw, 33vw"
                    src={option.image.url}
                    unoptimized={isLocalDevelopmentImage(option.image.url)}
                  />
                ) : (
                  <span aria-hidden="true" className={styles.imagePlaceholder}>NTT</span>
                )}
              </span>
              <span className={styles.optionContent}>
                <span aria-hidden="true" className={styles.radioIndicator} />
                <strong>{option.title}</strong>
                {option.description ? <span>{option.description}</span> : null}
              </span>
            </label>
          ))}
        </div>
      </fieldset>

      <div className={styles.formFeedback}>
        {state.kind === "error" && state.message ? (
          <div className={`${styles.feedbackMessage} ${styles.feedback_error}`} role="alert">
            <span>{state.message}</span>
            {state.requestId ? <small>Referência: {state.requestId}</small> : null}
            {state.message.includes("sessão") ? (
              <Link href={`/login?returnTo=${encodeURIComponent(`/questions/${questionId}`)}`}>
                Entrar novamente
              </Link>
            ) : null}
          </div>
        ) : null}
      </div>

      <button className="button buttonPrimary" disabled={busy} type="submit">
        {state.kind === "pending" ? (
          <><span aria-hidden="true" className={styles.spinner} /> Registrando…</>
        ) : state.kind === "success" ? (
          "Voto confirmado"
        ) : (
          "Confirmar voto"
        )}
      </button>

      {state.kind === "pending" ? (
        <LoadingOverlay
          description="Estamos validando sua escolha e garantindo que apenas um voto seja registrado."
          title="Registrando seu voto"
        />
      ) : state.kind === "success" ? (
        <LoadingOverlay
          description={state.message ?? "Atualizando a pergunta e o resultado."}
          requestId={state.requestId}
          title="Voto confirmado"
        />
      ) : null}
    </form>
  );
}

function isLocalDevelopmentImage(imageUrl: string): boolean {
  const hostname = new URL(imageUrl).hostname;

  return (
    hostname === "appserver" ||
    hostname === "127.0.0.1" ||
    hostname === "localhost" ||
    hostname.endsWith(".lndo.site")
  );
}

function idempotencyKeyFor(
  optionId: string,
  attemptRef: { current: IdempotentAttempt | null },
): string {
  if (attemptRef.current?.optionId === optionId) {
    return attemptRef.current.key;
  }

  const nextAttempt = { key: crypto.randomUUID(), optionId };
  attemptRef.current = nextAttempt;
  return nextAttempt.key;
}
