import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, describe, expect, it, vi } from "vitest";

import ErrorPage from "@/app/error";

afterEach(() => {
  vi.restoreAllMocks();
});

describe("ErrorPage", () => {
  it("invokes the Next.js reset callback", async () => {
    vi.spyOn(console, "error").mockImplementation(() => undefined);
    const reset = vi.fn();

    render(<ErrorPage error={new Error("test failure")} reset={reset} />);
    await userEvent.click(screen.getByRole("button", { name: "Tentar novamente" }));

    expect(reset).toHaveBeenCalledOnce();
  });
});
