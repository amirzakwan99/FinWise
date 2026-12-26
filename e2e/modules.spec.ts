import { test, expect } from "@playwright/test";
import type { BrowserContext } from "@playwright/test";
let session: Awaited<ReturnType<BrowserContext["cookies"]>> | undefined;
test.beforeEach(async ({ page, browserName }) => {
  if (session) {
    await page.context().addCookies(session);
    await page.setViewportSize({ width: 320, height: 800 });
    return;
  }
  const owner = "modules-" + browserName;
  await page.goto("/login");
  await page.getByLabel("Email").fill(owner + "@example.test");
  await page.getByLabel("FinWise password").fill("demo-" + owner + "-only");
  await page.getByRole("button", { name: "Sign in" }).click();
  await expect(page.getByRole("heading", { name: "Overview" })).toBeVisible();
  session = await page.context().cookies();
  await page.setViewportSize({ width: 320, height: 800 });
});
test.afterEach(async ({ page }) => {
  for (const width of [320, 390, 768, 1440]) {
    await page.setViewportSize({ width, height: 800 });
    expect(
      await page.evaluate(() => document.documentElement.scrollWidth),
    ).toBeLessThanOrEqual(width);
  }
});
test("create an allocation", async ({ page }) => {
  await page.goto("/accounts");
  await page.getByLabel("Name", { exact: true }).fill("Goal cash");
  await page.getByRole("button", { name: "Create" }).click();
  await expect(page.getByRole("article").first()).toBeVisible();
  await page.addInitScript(() => {
    Object.defineProperty(window.crypto, "randomUUID", { value: undefined });
  });
  await page.goto("/savings");
  await page.getByLabel("Goal name").fill("Trip");
  await page.getByLabel("Target · MYR").fill("500");
  await page.getByRole("button", { name: "Create goal" }).click();
  const goal = page.getByRole("article");
  await goal.locator("summary").first().click();
  await goal.getByLabel("Amount · MYR").first().fill("50");
  await goal.locator("form button").first().click();
  await expect(goal).toContainText("450.00");
});
test("CSV preview and queued posting", async ({ page }) => {
  await page.goto("/accounts");
  await page.getByLabel("Name", { exact: true }).fill("Import cash");
  await page.getByRole("button", { name: "Create" }).click();
  await expect(
    page.getByRole("article").filter({ hasText: "Import cash" }),
  ).toBeVisible();
  await page.goto("/imports");
  await page.locator("input[type=file]").setInputFiles({
    name: "synthetic.csv",
    mimeType: "text/csv",
    buffer: Buffer.from("Date,Amount,Currency\n2024-02-29,-8.20,MYR\n"),
  });
  await page.getByRole("button", { name: "Preview" }).click();
  await expect(page.getByRole("article")).toContainText("8.20");
  page.once("dialog", (d) => d.accept());
  await page.getByRole("button", { name: "Post all ready rows" }).click();
  await expect(
    page.getByRole("button", { name: "Post all ready rows" }),
  ).toHaveCount(0);
  await expect(async () => {
    await page.reload();
    await expect(page.getByRole("article")).toContainText("Posted", {
      timeout: 1000,
    });
  }).toPass({ timeout: 15000 });
});
test("statement difference", async ({ page }) => {
  await page.goto("/accounts");
  await page.getByLabel("Name", { exact: true }).fill("Statement wallet");
  await page.getByRole("button", { name: "Create" }).click();
  await expect(
    page.getByRole("article").filter({ hasText: "Statement wallet" }),
  ).toBeVisible();
  await page.goto("/reconcile");
  await page.getByLabel("Opening balance").fill("15");
  await page.getByLabel("Closing balance").fill("10");
  await page.getByRole("button", { name: "Start statement" }).click();
  await expect(page.locator("section")).toContainText("5.00");
});
test("read-only scenario", async ({ page }) => {
  await page.goto("/analytics");
  await page.getByLabel("Income change").fill("120");
  await page.getByRole("button", { name: "Calculate" }).click();
  await expect(page.locator("section [role=status]")).toContainText("120.00");
});
test("loan payment", async ({ page }) => {
  await page.goto("/accounts");
  await page.getByLabel("Name", { exact: true }).fill("Car loan");
  await page.getByLabel("Type").selectOption("liability");
  await page.getByRole("button", { name: "Create" }).click();
  await expect(
    page.getByRole("article").filter({ hasText: "Car loan" }),
  ).toBeVisible();
  await page.goto("/debts");
  await page.getByLabel("Principal").fill("120");
  await page.getByLabel("Months").fill("12");
  await page.getByRole("button", { name: "Open loan" }).click();
  const loan = page.getByRole("article");
  await loan.getByLabel("Principal").fill("20");
  await loan.getByRole("button", { name: "Record payment" }).click();
  await expect(loan).toContainText("100.00");
});
test("manual portfolio", async ({ page }) => {
  await page.goto("/accounts");
  await page.getByLabel("Name", { exact: true }).fill("Fund");
  await page.getByRole("button", { name: "Create" }).click();
  await expect(
    page.getByRole("article").filter({ hasText: "Fund" }),
  ).toBeVisible();
  await page.goto("/investments");
  await page.getByLabel("Unused asset").selectOption({ label: "Fund MYR" });
  await page.getByRole("button", { name: "Add instrument" }).click();
  await page.getByLabel("Units", { exact: true }).fill("1.2");
  await page.getByLabel("Unit price").fill("10");
  await page.getByRole("button", { name: "Save activity" }).click();
  await expect(page.getByRole("article")).toContainText("12.00");
  await expect(page.getByRole("article")).toContainText("Price missing");
});
test("net worth adapters", async ({ page }) => {
  await page.goto("/networth");
  await page.getByRole("button", { name: "Save snapshot" }).click();
  const summary = page.getByRole("article");
  await expect(summary).toContainText("Missing valuation");
  await expect(summary).toContainText("Partial total");
  await expect(
    summary.locator("p").filter({ hasText: "Car loan" }),
  ).toHaveCount(1);
  await expect(summary.locator("p").filter({ hasText: "Fund" })).toHaveCount(1);
});
test("calendar export", async ({ page }) => {
  await page.goto("/calendar");
  await page.getByLabel("Event name").fill("Payday");
  await page.getByRole("button", { name: "Add event" }).click();
  await expect(page.getByRole("heading", { name: "Payday" })).toBeVisible();
  await page.getByRole("button", { name: "Month", exact: true }).click();
  page.once("dialog", (d) => d.accept());
  const file = page.waitForEvent("download");
  await page.getByRole("button", { name: "Export ICS" }).click();
  expect((await file).suggestedFilename()).toBe("finwise.ics");
});
test("private queued export", async ({ page }) => {
  await page.goto("/reports");
  await page.getByRole("checkbox", { name: /export these/ }).check();
  page.on("dialog", (d) => d.accept());
  await page.getByRole("button", { name: "Request export" }).click();
  await expect(page.getByRole("article").first()).toBeVisible();
  await expect(async () => {
    await page.reload();
    await expect(page.getByRole("link", { name: "Download" })).toBeVisible({
      timeout: 1000,
    });
  }).toPass({ timeout: 18000 });
  const file = page.waitForEvent("download");
  await page.getByRole("link", { name: "Download" }).click();
  expect((await file).suggestedFilename()).toBe("finwise-transactions.csv");
});
test("plan a bill", async ({ page }) => {
  await page.goto("/commitments");
  await page.getByLabel("Bill name").fill("Apartment");
  await page.getByLabel("Amount", { exact: true }).fill("90");
  await page.getByRole("button", { name: "Plan bill" }).click();
  await expect(page.getByRole("article")).toContainText("90.00");
});
