import { expect, test } from "@playwright/test";
for (const width of [320, 390, 768, 1440]) {
  test(`preview at ${width}px`, async ({ page }) => {
    await page.setViewportSize({ width, height: 800 });
    await page.goto("/");
    await expect(page.getByRole("heading")).toContainText("Personal finance");
    await expect(page.locator("img")).toHaveJSProperty("complete", true);
    expect(
      await page
        .locator("img")
        .evaluate((img) => (img as HTMLImageElement).naturalWidth),
    ).toBeGreaterThan(0);
    await page.locator("summary").focus();
    await page.keyboard.press("Enter");
    await expect(page.locator("details p")).toBeVisible();
    for (const language of ["en", "ms"]) {
      await page.locator("select").first().selectOption(language);
      for (const theme of ["system", "light", "dark"]) {
        await page.locator("select").last().selectOption(theme);
        expect(
          await page.evaluate(() => document.documentElement.scrollWidth),
        ).toBeLessThanOrEqual(width);
      }
    }
    await page.reload();
    await expect(page.locator(".canvas")).toHaveAttribute("lang", "ms");
    await expect(page.locator(".canvas")).toHaveAttribute("data-mode", "dark");
  });
}
