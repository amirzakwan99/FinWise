// @vitest-environment jsdom
import { expect, test } from "vitest";
import { render, screen, fireEvent } from "@testing-library/react";
import Welcome from "./welcome";

test("preview switches languages and links to sign-in", () => {
  render(<Welcome locale="en" />);
  expect(screen.getByRole("heading").textContent).toContain("Personal finance");
  fireEvent.change(screen.getByLabelText("Language"), {
    target: { value: "ms" },
  });
  expect(screen.getByRole("heading").textContent).toContain("Kewangan");
  expect(screen.getByRole("link").getAttribute("href")).toBe("/login?lang=ms");
});
