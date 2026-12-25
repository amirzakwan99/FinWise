// @vitest-environment jsdom
import { expect, test } from "vitest";
import { render, screen } from "@testing-library/react";
import AppLayout from "./app-layout";

test("the starter shell has no records or navigation", () => {
  render(<AppLayout />);
  expect(screen.getByRole("main").childElementCount).toBe(0);
  expect(screen.queryByRole("link")).toBeNull();
});
