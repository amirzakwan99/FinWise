// @vitest-environment jsdom
import { render, screen, fireEvent, cleanup } from "@testing-library/react";
import { afterEach, expect, test } from "vitest";
import Identity from "./identity";

afterEach(cleanup);
test("private login asks only for FinWise credentials", () => {
  render(<Identity screen="login" />);
  expect(screen.queryByText("Create account")).toBeNull();
  expect(
    Array.from(document.querySelectorAll("input"), (input) => input.name),
  ).toEqual(["email", "password"]);
});
test("authenticator and recovery are distinct inputs", () => {
  render(<Identity screen="challenge" />);
  expect(screen.getByLabelText("Authenticator code")).toBeTruthy();
  fireEvent.click(screen.getByText("Use a recovery code"));
  expect(screen.queryByLabelText("Authenticator code")).toBeNull();
  expect(screen.getByLabelText("Recovery code")).toBeTruthy();
});
