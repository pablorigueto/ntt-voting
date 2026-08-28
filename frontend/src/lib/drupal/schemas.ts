import { z } from "zod";

const uuid = z.string().uuid();

export const questionSummarySchema = z
  .object({
    accepting_votes: z.boolean(),
    id: uuid,
    question: z.string(),
    show_results: z.boolean(),
  })
  .strict();

export const questionOptionSchema = z
  .object({
    description: z.string(),
    id: uuid,
    image: z
      .object({
        alt: z.string(),
        url: z.string().url(),
      })
      .strict()
      .nullable(),
    title: z.string(),
  })
  .strict();

export const questionDetailSchema = questionSummarySchema
  .extend({
    can_vote: z.boolean(),
    has_voted: z.boolean(),
    options: z.array(questionOptionSchema),
  })
  .strict();

export const questionDetailDocumentSchema = z
  .object({ data: questionDetailSchema })
  .strict();

export const questionCollectionSchema = z
  .object({
    data: z.array(questionSummarySchema),
    meta: z
      .object({
        limit: z.number().int().min(1).max(50),
        offset: z.number().int().nonnegative(),
        total: z.number().int().nonnegative(),
      })
      .strict(),
  })
  .strict();

export const voteDocumentSchema = z
  .object({
    data: z
      .object({
        created_at: z.string(),
        id: uuid,
        option_id: uuid,
        question_id: uuid,
      })
      .strict(),
  })
  .strict();

export const questionResultsSchema = z
  .object({
    data: z
      .object({
        options: z.array(
          z
            .object({
              id: uuid,
              percentage: z.number().min(0).max(100),
              title: z.string(),
              votes: z.number().int().nonnegative(),
            })
            .strict(),
        ),
        question_id: uuid,
        total_votes: z.number().int().nonnegative(),
      })
      .strict(),
  })
  .strict();

export const problemDetailsSchema = z.object({
  detail: z.string(),
  errors: z.record(z.string(), z.array(z.string())).optional(),
  instance: z.string(),
  status: z.number().int(),
  title: z.string(),
  type: z.string(),
});

export type ProblemDetails = z.infer<typeof problemDetailsSchema>;
export type QuestionCollection = z.infer<typeof questionCollectionSchema>;
export type QuestionDetail = z.infer<typeof questionDetailSchema>;
export type QuestionOption = z.infer<typeof questionOptionSchema>;
export type QuestionResults = z.infer<typeof questionResultsSchema>["data"];
export type QuestionSummary = z.infer<typeof questionSummarySchema>;
export type VoteDocument = z.infer<typeof voteDocumentSchema>;
