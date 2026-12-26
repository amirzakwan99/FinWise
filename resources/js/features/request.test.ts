import { afterEach, expect, test, vi } from "vitest";
import { idempotencyKey } from "./request";

afterEach(() => {
  vi.unstubAllGlobals();
});

test("uses the browser UUID generator when available", () => {
  const uuid = "01234567-89ab-4def-8123-456789abcdef";
  vi.stubGlobal("crypto", { randomUUID: () => uuid });
  expect(idempotencyKey()).toBe(uuid);
});

test("generates distinct UUIDv4 keys without randomUUID", () => {
  const getRandomValues = crypto.getRandomValues.bind(crypto);
  vi.stubGlobal("crypto", { getRandomValues });
  const keys = Array.from({ length: 32 }, () => idempotencyKey());
  expect(new Set(keys).size).toBe(keys.length);
  for (const key of keys) {
    expect(key).toMatch(
      /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/,
    );
  }
});
