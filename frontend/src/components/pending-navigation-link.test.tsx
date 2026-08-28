import { act, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

import { PendingNavigationLink } from "@/components/pending-navigation-link";

const { push } = vi.hoisted(() => ({ push: vi.fn() }));
const requestAnimationFrameMock = vi.fn<
  (callback: FrameRequestCallback) => number
>();

vi.mock("next/navigation", () => ({
  useRouter: () => ({ push }),
}));

beforeEach(() => {
  vi.useFakeTimers();
  push.mockReset();
  requestAnimationFrameMock.mockReset();
  requestAnimationFrameMock.mockImplementation((callback) => {
    callback(0);
    return 1;
  });
  vi.stubGlobal("requestAnimationFrame", requestAnimationFrameMock);
});

afterEach(() => {
  vi.useRealTimers();
  vi.unstubAllGlobals();
});

describe("PendingNavigationLink", () => {
  it("keeps a real href, paints feedback, and pushes only one navigation", () => {
    const { container } = renderVotingLink();

    const link = screen.getByRole("link", { name: "Acessar votação" });
    expect(link).toHaveAttribute(
      "href",
      "/questions/11111111-1111-4111-8111-111111111111",
    );

    fireEvent.click(link);
    fireEvent.click(link);

    expect(link).toHaveAttribute("aria-busy", "true");
    expect(link).toHaveTextContent("Abrindo…");
    const feedback = screen.getByRole("status", { name: "Abrindo a votação" });
    expect(feedback).toHaveTextContent("Carregando a pergunta e as alternativas.");
    expect(feedback.parentElement).toBe(document.body);
    expect(feedback).toHaveFocus();
    expect(container).toHaveAttribute("inert");
    expect(requestAnimationFrameMock).toHaveBeenCalledOnce();
    expect(push).not.toHaveBeenCalled();

    act(() => vi.runAllTimers());

    expect(push).toHaveBeenCalledOnce();
    expect(push).toHaveBeenCalledWith(
      "/questions/11111111-1111-4111-8111-111111111111",
      undefined,
    );
  });

  it("leaves modified clicks to the browser", () => {
    renderVotingLink();
    const link = screen.getByRole("link", { name: "Acessar votação" });
    const modifiedClick = new MouseEvent("click", {
      bubbles: true,
      button: 0,
      cancelable: true,
      ctrlKey: true,
    });

    act(() => link.dispatchEvent(modifiedClick));

    expect(modifiedClick.defaultPrevented).toBe(false);
    expect(requestAnimationFrameMock).not.toHaveBeenCalled();
    expect(screen.queryByRole("status")).not.toBeInTheDocument();
    expect(push).not.toHaveBeenCalled();
  });

  it("unlocks the link when a page is restored from the back-forward cache", () => {
    const { container } = renderVotingLink();
    const link = screen.getByRole("link", { name: "Acessar votação" });
    fireEvent.click(link);

    const historyRestore = new Event("pageshow");
    Object.defineProperty(historyRestore, "persisted", { value: true });
    fireEvent(window, historyRestore);

    expect(link).toHaveAttribute("aria-busy", "false");
    expect(link).toHaveTextContent("Acessar votação");
    expect(screen.queryByRole("status")).not.toBeInTheDocument();
    expect(container).not.toHaveAttribute("inert");
  });
});

function renderVotingLink() {
  return render(
    <PendingNavigationLink
      href="/questions/11111111-1111-4111-8111-111111111111"
      loadingDescription="Carregando a pergunta e as alternativas."
      loadingTitle="Abrindo a votação"
      pendingLabel="Abrindo…"
    >
      Acessar votação
    </PendingNavigationLink>,
  );
}
