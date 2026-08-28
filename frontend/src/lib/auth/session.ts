import { z } from "zod";

export const storedSessionSchema = z
  .object({
    accessToken: z.string().min(1),
    accessTokenExpiresAt: z.number().int().positive(),
    createdAt: z.number().int().positive(),
    expiresAt: z.number().int().positive(),
    refreshToken: z.string().min(1),
    scope: z.string(),
  })
  .strict();

export type StoredSession = z.infer<typeof storedSessionSchema>;

export function parseStoredSession(value: string): StoredSession | null {
  try {
    const parsed = storedSessionSchema.safeParse(JSON.parse(value));
    return parsed.success ? parsed.data : null;
  } catch {
    return null;
  }
}

export type OAuthTokenSet = Readonly<{
  accessToken: string;
  expiresIn: number;
  refreshToken: string;
  scope: string;
}>;
