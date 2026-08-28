import { fireEvent, render, screen } from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

import { AuthLogoutForm, AuthRedirectLink } from "@/components/auth-actions";

const requestAnimationFrameMock = vi.fn<(callback: FrameRequestCallback) => number>();

beforeEach(() => {
  requestAnimationFrameMock.mockReset();
  vi.stubGlobal("requestAnimationFrame", requestAnimationFrameMock);
});

afterEach(() => {
  vi.unstubAllGlobals();
});

describe("AuthRedirectLink", () => {
  it("shows immediate feedback and locks repeated document navigations", () => {
    const { container } = render(
      <AuthRedirectLink
        className="button"
        href="/api/auth/login?returnTo=%2Fquestions"
        loadingDescription="Abrindo o provedor de identidade."
        loadingTitle="Conectando com segurança"
        pendingLabel="Conectando…"
      >
        Continuar para o Drupal
      </AuthRedirectLink>,
    );

    const link = screen.getByRole("link", { name: "Continuar para o Drupal" });
    expect(link).toHaveAttribute("href", "/api/auth/login?returnTo=%2Fquestions");

    fireEvent.click(link);

    expect(link).toHaveAttribute("aria-busy", "true");
    expect(link).toHaveTextContent("Conectando…");
    const feedback = screen.getByRole("status", { name: "Conectando com segurança" });
    expect(feedback).toHaveTextContent("Abrindo o provedor de identidade.");
    expect(feedback.parentElement).toBe(document.body);
    expect(container).toHaveAttribute("inert");
    expect(requestAnimationFrameMock).toHaveBeenCalledOnce();

    fireEvent.click(link);
    expect(requestAnimationFrameMock).toHaveBeenCalledOnce();

    const historyRestore = new Event("pageshow");
    Object.defineProperty(historyRestore, "persisted", { value: true });
    fireEvent(window, historyRestore);
    expect(link).toHaveAttribute("aria-busy", "false");
    expect(link).toHaveTextContent("Continuar para o Drupal");
    expect(screen.queryByRole("status")).not.toBeInTheDocument();
    expect(container).not.toHaveAttribute("inert");
  });

  it("leaves modified clicks as normal browser navigation", () => {
    render(
      <AuthRedirectLink
        className="button"
        href="/api/auth/login"
        loadingDescription="Abrindo o provedor de identidade."
        loadingTitle="Conectando com segurança"
        pendingLabel="Conectando…"
      >
        Continuar para o Drupal
      </AuthRedirectLink>,
    );

    const link = screen.getByRole("link", { name: "Continuar para o Drupal" });
    link.addEventListener("click", (event) => event.preventDefault(), { once: true });
    fireEvent.click(link, { ctrlKey: true });

    expect(screen.queryByRole("status")).not.toBeInTheDocument();
    expect(requestAnimationFrameMock).not.toHaveBeenCalled();
  });
});

describe("AuthLogoutForm", () => {
  it("keeps the secure POST and shows feedback while the session is revoked", () => {
    const { container } = render(<AuthLogoutForm />);
    const form = container.querySelector("form");
    expect(form).not.toBeNull();
    expect(form).toHaveAttribute("action", "/api/auth/logout");
    expect(form).toHaveAttribute("method", "post");
    const button = screen.getByRole("button", { name: "Sair" });

    fireEvent.submit(form!);

    expect(form).toHaveAttribute("aria-busy", "true");
    expect(button).toBeDisabled();
    expect(button).toHaveTextContent("Saindo…");
    expect(screen.getByRole("status", { name: "Encerrando sua sessão" }))
      .toHaveTextContent("revogando os tokens");
    expect(requestAnimationFrameMock).toHaveBeenCalledOnce();

    fireEvent.submit(form!);
    expect(requestAnimationFrameMock).toHaveBeenCalledOnce();
  });
});
