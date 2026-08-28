export const QUESTIONS_PAGE_SIZE = 12;

const MAX_QUESTION_PAGE = 10_000;

export type QuestionPageQuery = string | string[] | undefined;

export function parseQuestionPage(value: QuestionPageQuery): number {
  if (typeof value !== "string" || !/^[1-9]\d*$/.test(value)) {
    return 1;
  }

  const page = Number(value);
  return Number.isSafeInteger(page) && page <= MAX_QUESTION_PAGE ? page : 1;
}

export function isCanonicalQuestionPage(
  value: QuestionPageQuery,
  page: number,
): boolean {
  if (value === undefined) {
    return page === 1;
  }

  return typeof value === "string" && page > 1 && value === String(page);
}

export function questionPageOffset(page: number): number {
  return (page - 1) * QUESTIONS_PAGE_SIZE;
}

export function questionPageCount(total: number): number {
  return Math.ceil(total / QUESTIONS_PAGE_SIZE);
}

export function questionPageHref(page: number): string {
  return page <= 1 ? "/questions" : `/questions?page=${page}`;
}
