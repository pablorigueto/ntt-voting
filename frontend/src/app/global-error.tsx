"use client";

export default function GlobalError({
  reset,
}: Readonly<{ error: Error & { digest?: string }; reset: () => void }>) {
  return (
    <html lang="pt-BR">
      <body>
        <main className="pageContainer pageSection">
          <section className="globalError" role="alert">
            <h1>A aplicação encontrou um erro</h1>
            <p>Atualize a página ou tente novamente em instantes.</p>
            <button className="button buttonPrimary" onClick={reset} type="button">
              Tentar novamente
            </button>
          </section>
        </main>
      </body>
    </html>
  );
}
