// @vitest-environment node

import { NextRequest } from "next/server";
import { describe, expect, it, vi } from "vitest";

import { readJsonObject } from "@/lib/http/bff";

vi.mock("server-only", () => ({}));

describe("readJsonObject", () => {
  it("parses a bounded JSON body without relying on Content-Length", async () => {
    const request = jsonRequest(JSON.stringify({ option_uuid: "example" }));
    expect(request.headers.get("Content-Length")).toBeNull();

    await expect(readJsonObject(request)).resolves.toEqual({ option_uuid: "example" });
  });

  it("rejects an oversized body even when Content-Length is omitted", async () => {
    const request = jsonRequest(JSON.stringify({ value: "x".repeat(1_024) }));
    expect(request.headers.get("Content-Length")).toBeNull();

    await expect(readJsonObject(request)).rejects.toMatchObject({
      code: "payload-too-large",
      status: 413,
    });
  });
});

function jsonRequest(body: string): NextRequest {
  return new NextRequest("http://localhost/api/v1/questions/example/votes", {
    body,
    headers: { "Content-Type": "application/json" },
    method: "POST",
  });
}
