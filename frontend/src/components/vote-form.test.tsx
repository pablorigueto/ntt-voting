import { fireEvent, render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, describe, expect, it, vi } from "vitest";

import { VoteForm } from "@/components/vote-form";

const refresh = vi.fn();

vi.mock("next/navigation", () => ({
  useRouter: () => ({ refresh }),
}));

vi.mock("next/image", () => ({
  default: ({ alt }: { alt: string }) => <span role="img" aria-label={alt} />,
}));

const QUESTION_ID = "11111111-1111-4111-8111-111111111111";
const OPTIONS = [
  {
    description: "Primeira alternativa",
    id: "22222222-2222-4222-8222-222222222222",
    image: null,
    title: "Opção A",
  },
  {
    description: "Segunda alternativa",
    id: "33333333-3333-4333-8333-333333333333",
    image: null,
    title: "Opção B",
  },
] as const;

afterEach(() => {
  vi.restoreAllMocks();
  vi.unstubAllGlobals();
  refresh.mockReset();
});

describe("VoteForm", () => {
  it("requires an option before submitting", async () => {
    render(<VoteForm options={OPTIONS} questionId={QUESTION_ID} showResults />);

    await userEvent.click(screen.getByRole("button", { name: "Confirmar voto" }));

    expect(screen.getByRole("alert")).toHaveTextContent("Selecione uma opção");
  });

  it("locks duplicate submissions and sends one idempotency key", async () => {
    let resolveFetch: ((response: Response) => void) | undefined;
    const fetchMock = vi.fn(
      (input: RequestInfo | URL, init?: RequestInit) => {
        void input;
        void init;

        return new Promise<Response>((resolve) => {
          resolveFetch = resolve;
        });
      },
    );
    vi.stubGlobal("fetch", fetchMock);
    const { container } = render(
      <VoteForm options={OPTIONS} questionId={QUESTION_ID} showResults />,
    );

    await userEvent.click(screen.getByRole("radio", { name: /Opção A/ }));
    const form = container.querySelector("form");
    expect(form).not.toBeNull();
    fireEvent.submit(form!);
    fireEvent.submit(form!);

    expect(fetchMock).toHaveBeenCalledTimes(1);
    const request = fetchMock.mock.calls[0]![1]!;
    const headers = request.headers as Record<string, string>;
    expect(headers["Idempotency-Key"]).toMatch(/^[0-9a-f-]{36}$/);
    expect(request.body).toBe(JSON.stringify({ option_uuid: OPTIONS[0].id }));

    resolveFetch?.(
      Response.json(
        {
          message: "Voto registrado com sucesso.",
          replayed: false,
          requestId: "44444444-4444-4444-8444-444444444444",
        },
        { status: 201 },
      ),
    );
    await waitFor(() => expect(refresh).toHaveBeenCalledOnce());
    expect(screen.getByRole("button", { name: "Voto confirmado" })).toBeDisabled();
  });

  it("shows the safe BFF error and enables a retry", async () => {
    vi.stubGlobal(
      "fetch",
      vi.fn().mockResolvedValue(
        Response.json(
          {
            code: "rate-limit-exceeded",
            message: "Muitas tentativas foram feitas. Aguarde um instante e tente novamente.",
            requestId: "55555555-5555-4555-8555-555555555555",
          },
          { status: 429 },
        ),
      ),
    );
    render(<VoteForm options={OPTIONS} questionId={QUESTION_ID} showResults={false} />);

    await userEvent.click(screen.getByRole("radio", { name: /Opção B/ }));
    await userEvent.click(screen.getByRole("button", { name: "Confirmar voto" }));

    expect(await screen.findByRole("alert")).toHaveTextContent("Muitas tentativas");
    expect(screen.getByRole("button", { name: "Confirmar voto" })).toBeEnabled();
  });
});
