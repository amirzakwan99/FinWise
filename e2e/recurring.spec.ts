import { test, expect } from "@playwright/test";
test("recurring preview and pause", async ({ page, browserName }) => {
  const owner = "recurring-" + browserName;
  await page.goto("/login");
  await page.getByLabel("Email").fill(owner + "@example.test");
  await page.getByLabel("FinWise password").fill("demo-" + owner + "-only");
  await page.getByRole("button", { name: "Sign in" }).click();
  await expect(page.getByRole("heading", { name: "Overview" })).toBeVisible();
  await page.goto("/accounts");
  await page.getByLabel("Name", { exact: true }).fill("Wallet");
  await page.getByRole("button", { name: "Create" }).click();
  await expect(page.getByRole("article")).toBeVisible();
  await page.setViewportSize({ width: 320, height: 800 });
  await page.getByRole("button", { name: "More", exact: true }).click();
  await page.getByRole("link", { name: "Recurring" }).click();
  await page.getByLabel("Name", { exact: true }).fill("Rent");
  await page.getByLabel("Amount · MYR").fill("10");
  await page.getByLabel("First date").fill("2032-01-31");
  await page.getByRole("button", { name: "Save schedule" }).click();
  await expect(page.getByRole("article")).toContainText("2032-02-29");
  await page.getByRole("button", { name: "Pause" }).click();
  await expect(page.getByRole("button", { name: /Resume/ })).toBeVisible();
  for (const width of [320, 390, 768, 1440]) {
    await page.setViewportSize({ width, height: 800 });
    expect(
      await page.evaluate(() => document.documentElement.scrollWidth),
    ).toBeLessThanOrEqual(width);
  }
});
