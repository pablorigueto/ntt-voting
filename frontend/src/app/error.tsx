"use client";

import { useEffect } from "react";

export default function ErrorPage({
  error,
  reset,
}: Readonly<{ error: Error & { digest?: string }; reset: () => void }>) {
  useEffect(() => {
    console.error("Unexpected frontend rendering failure.", { digest: error.digest });
  }, [error]);

  return (
    <div className="pageContainer pageSection">
      <section className="globalError" role="alert">
        <p className="eyebrow">Algo saiu do esperado</p>
        <h1>Não foi possível exibir esta página</h1>
        <p>Tente novamente. Se o problema continuar, informe o horário da ocorrência.</p>
        <button className="button buttonPrimary" onClick={reset} type="button">
          Tentar novamente
        </button>
      </section>
    </div>
  );
}
