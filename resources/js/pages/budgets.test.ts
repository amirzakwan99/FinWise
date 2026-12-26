import { test, expect } from "vitest";
import { decimal, progress } from "./budgets";
test("exact editing across exponents and amounts above Number precision", () => {
  expect(decimal("1", 3)).toBe("0.001");
  expect(decimal("123", 0)).toBe("123");
  expect(decimal("999999999999999999", 2)).toBe("9999999999999999.99");
});
test("visual progress is bounded independently of actual spending", () => {
  expect(progress("9000", "10000")).toBe("90");
  expect(progress("-1", "100")).toBe("0");
  expect(progress("101", "100")).toBe("100");
  expect(progress("999999999999999998", "999999999999999999")).toBe("99");
});
