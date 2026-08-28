import { render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";

import { Results } from "@/components/results";

describe("Results", () => {
  it("announces totals and accessible progress values", () => {
    render(
      <Results
        results={{
          options: [
            {
              id: "11111111-1111-4111-8111-111111111111",
              percentage: 75,
              title: "Opção A",
              votes: 3,
            },
            {
              id: "22222222-2222-4222-8222-222222222222",
              percentage: 25,
              title: "Opção B",
              votes: 1,
            },
          ],
          question_id: "33333333-3333-4333-8333-333333333333",
          total_votes: 4,
        }}
      />,
    );

    expect(screen.getByText("4")).toBeInTheDocument();
    const firstResult = screen.getByRole("progressbar", { name: /Opção A: 3 votos, 75%/ });
    expect(firstResult.tagName).toBe("PROGRESS");
    expect(firstResult).toHaveAttribute("max", "100");
    expect(firstResult).toHaveAttribute("value", "75");
    expect(firstResult).not.toHaveAttribute("style");
    expect(screen.getByRole("progressbar", { name: /Opção B: 1 voto, 25%/ })).toBeVisible();
  });
});
