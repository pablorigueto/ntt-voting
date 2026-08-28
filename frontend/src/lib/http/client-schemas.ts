import { z } from "zod";

export const voteSuccessSchema = z.object({
  message: z.string(),
  replayed: z.boolean(),
  requestId: z.string(),
});

export const voteFailureSchema = z.object({
  code: z.string(),
  message: z.string(),
  requestId: z.string().optional(),
});
