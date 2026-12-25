// @vitest-environment jsdom
import { test, expect } from "vitest";
import { render } from "@testing-library/react";
import { Amount, Preferences, Dates, Table, Notice } from "./ui";
test("formats exact minor units and removes hidden amounts from the DOM", () => {
  const amount = <Amount minor="900719925474099199" />;
  const view = render(amount);
  expect(view.container.textContent).toContain("9,007,199,254,740,991.99");
  view.rerender(
    <Preferences.Provider value={{ lang: "ms", hidden: true }}>
      {amount}
      <Dates />
      <Table caption="A">
        <tbody />
      </Table>
      <Notice state="denied" />
    </Preferences.Provider>,
  );
  expect(view.container.textContent).toContain("Akses ditolak");
  expect(view.container.innerHTML).not.toContain("991");
  expect(view.getByLabelText("Hingga")).toHaveProperty("type", "date");
});
