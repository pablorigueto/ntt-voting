import { describe, expect, it } from "vitest";

import {
  isCanonicalQuestionPage,
  parseQuestionPage,
  questionPageCount,
  questionPageHref,
  questionPageOffset,
  QUESTIONS_PAGE_SIZE,
} from "@/lib/drupal/question-pagination";

describe("question pagination", () => {
  it.each([
    [undefined, 1],
    ["2", 2],
    ["0", 1],
    ["-1", 1],
    ["1.5", 1],
    ["10001", 1],
    [["2", "3"], 1],
  ])("normalizes page query %j to %i", (query, expected) => {
    expect(parseQuestionPage(query)).toBe(expected);
  });

  it("calculates bounded API offsets and page counts", () => {
    expect(QUESTIONS_PAGE_SIZE).toBe(12);
    expect(questionPageOffset(3)).toBe(24);
    expect(questionPageCount(0)).toBe(0);
    expect(questionPageCount(25)).toBe(3);
  });

  it("builds canonical list URLs", () => {
    expect(questionPageHref(1)).toBe("/questions");
    expect(questionPageHref(4)).toBe("/questions?page=4");
    expect(isCanonicalQuestionPage(undefined, 1)).toBe(true);
    expect(isCanonicalQuestionPage("1", 1)).toBe(false);
    expect(isCanonicalQuestionPage("4", 4)).toBe(true);
  });
});
