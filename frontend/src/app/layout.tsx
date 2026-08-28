import type { Metadata } from "next";

import { SiteHeader } from "@/components/site-header";
import "./globals.css";

export const metadata: Metadata = {
  description: "Interface segura de votação integrada ao Drupal 11.",
  title: {
    default: "Votações | NTT DATA",
    template: "%s | NTT DATA Votações",
  },
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="pt-BR">
      <body>
        <a className="skipLink" href="#main-content">
          Ir para o conteúdo principal
        </a>
        <SiteHeader />
        <main id="main-content">{children}</main>
        <footer className="siteFooter">
          <div className="pageContainer footerInner">
            <p>NTT DATA Votações</p>
            <p>Uma pessoa, um voto por pergunta.</p>
          </div>
        </footer>
      </body>
    </html>
  );
}
