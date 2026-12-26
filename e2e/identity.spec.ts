import { expect, test, type Page } from "@playwright/test";

async function checkWidth(page: Page) {
  for (const width of [320, 390, 768, 1440]) {
    await page.setViewportSize({ width, height: 800 });
    for (const colorScheme of ["light", "dark"] as const) {
      await page.emulateMedia({ colorScheme });
      expect(
        await page.evaluate(() => document.documentElement.scrollWidth),
      ).toBeLessThanOrEqual(width);
    }
  }
}

test("private workspace, CSRF, revocation and logout", async ({
  page,
  browser,
  browserName,
  baseURL,
}) => {
  const email = browserName + "@example.test";
  const password = "demo-" + browserName + "-only";
  const second = await browser.newPage({ baseURL });
  const login = async (target: Page) => {
    await target.goto("/login");
    await target.getByLabel("Email").fill(email);
    await target.getByLabel("FinWise password").fill(password);
    await target.getByRole("button", { name: "Sign in" }).click();
    await expect(
      target.getByRole("heading", { name: "Overview" }),
    ).toBeVisible();
  };
  try {
    await page.goto("/");
    await page.getByRole("link", { name: "Sign in" }).click();
    await expect(page.getByRole("heading", { name: "Sign in" })).toBeVisible();
    await checkWidth(page);
    const csrf = await page.request.post("/login", {
      headers: { "Sec-Fetch-Site": "cross-site", Accept: "application/json" },
      data: { email, password },
    });
    expect(csrf.status()).toBe(419);
    await login(second);
    await login(page);
    await checkWidth(page);
    await page.setViewportSize({ width: 320, height: 720 });
    await page.emulateMedia({ reducedMotion: "reduce" });
    const more = page.getByRole("button", { name: "More", exact: true });
    await more.focus();
    await page.keyboard.press("Enter");
    const dialog = page.getByRole("dialog");
    await dialog.getByLabel("Appearance").selectOption("dark");
    await dialog.getByText("Hide amounts").click();
    await page.keyboard.press("Escape");
    await expect(more).toBeFocused();
    await page.reload();
    await expect(page.locator(".canvas")).toHaveAttribute("data-mode", "dark");
    await more.click();
    await expect(dialog.getByText("Hide amounts")).toHaveAttribute(
      "aria-pressed",
      "true",
    );
    await dialog.getByText("Close").click();
    for (const item of await page
      .locator("nav > a:visible, nav > button:visible")
      .all())
      expect((await item.boundingBox())?.height).toBeGreaterThanOrEqual(44);
    await page.getByRole("button", { name: "Quick actions" }).click();
    await dialog.getByText("Edit profile").click();
    await expect(page).toHaveURL(/#profile/);
    // Simulate Web Crypto on a plain HTTP LAN origin before opening Activity.
    await page.addInitScript(() => {
      Object.defineProperty(window.crypto, "randomUUID", { value: undefined });
    });
    await page.goto("/accounts");
    await page.getByLabel("Name", { exact: true }).fill("Demo cash");
    await page.getByLabel("Type").selectOption("cash");
    await page.getByRole("button", { name: "Create" }).click();
    await expect(page.getByRole("article")).toContainText("Demo cash");
    await expect(page.getByRole("article")).toContainText("••••");
    await more.click();
    await dialog.getByText("Hide amounts").click();
    await dialog.getByText("Close").click();
    await expect(page.getByRole("article")).toContainText("0.00");
    await checkWidth(page);
    await page.setViewportSize({ width: 320, height: 720 });
    await page.getByRole("button", { name: "Quick actions" }).click();
    await dialog.getByRole("link", { name: "Add" }).click();
    await page.getByLabel("Amount · MYR").fill("12.34");
    await page.getByRole("button", { name: "Post", exact: true }).click();
    await expect(page.locator("a.entry").first()).toContainText("12.34");
    await checkWidth(page);
    await page.setViewportSize({ width: 320, height: 720 });
    await more.click();
    await dialog.getByRole("link", { name: "Budgets" }).click();
    await page.getByLabel("Monthly limit · MYR").fill("10");
    await page.getByRole("button", { name: "Save limit" }).click();
    await expect(page.getByText("Over budget", { exact: true })).toBeVisible();
    await expect(page.getByRole("article")).toContainText("12.34");
    await checkWidth(page);
    await page.getByRole("link", { name: "Edit", exact: true }).click();
    await page.getByLabel("Monthly limit · MYR").fill("20");
    await page.getByRole("button", { name: "Save limit" }).click();
    await expect(page.getByRole("article")).toContainText("7.66");
    await more.click();
    await dialog.getByText("Hide amounts").click();
    await expect(page.locator("article")).toContainText("••••");
    await dialog.getByText("Hide amounts").click();
    await dialog.getByText("Close").click();
    await page.goto("/dashboard");
    await expect(page.locator(".metrics")).toContainText("12.34");
    await expect(page.locator(".metrics")).toContainText("No income");
    await expect(page.getByRole("table")).toHaveCount(2);
    await page.getByRole("button", { name: "Hide", exact: true }).click();
    await expect(
      page.getByRole("button", { name: "Show", exact: true }),
    ).toBeVisible();
    await checkWidth(page);
    await page.locator("a.entry").first().click();
    page.once("dialog", (dialog) => dialog.accept());
    await page.getByRole("button", { name: "Reverse", exact: true }).click();
    await expect(
      page.getByRole("link", { name: "Replace", exact: true }),
    ).toBeVisible();
    await page.setViewportSize({ width: 320, height: 720 });
    await page.goto("/workspace");
    await page.getByLabel("Workspace name").fill("My private space");
    await page.getByLabel("Time zone").selectOption("Asia/Kuching");
    await page.getByRole("button", { name: "Save changes" }).click();
    await expect(
      page.getByRole("heading", { name: "My private space" }),
    ).toBeVisible();
    await expect(page.getByLabel("Time zone")).toHaveValue("Asia/Kuching");
    const sessions = page
      .locator("section")
      .filter({ hasText: "Other sessions" });
    await sessions.getByLabel("Current password").fill(password);
    page.once("dialog", (dialog) => dialog.accept());
    await sessions.getByRole("button").click();
    await expect(
      page.getByRole("heading", { name: "Other sessions (0)" }),
    ).toBeVisible();
    await second.goto("/workspace");
    await expect(second).toHaveURL(/\/login/);
    const change = page
      .locator("section")
      .filter({ hasText: "Change password" });
    await change.getByLabel("Current password").fill(password);
    const replacement = password + "-changed";
    await change.getByLabel("New password").fill(replacement);
    await change.getByLabel("Confirm password").fill(replacement);
    await Promise.all([
      page.waitForEvent("domcontentloaded"),
      page
        .waitForResponse((r) => r.url().endsWith("/user/password"))
        .then((r) => expect(r.status()).toBe(204)),
      change.getByRole("button").click(),
    ]);
    await page.waitForLoadState("domcontentloaded");
    await page.getByRole("button", { name: "Sign out", exact: true }).click();
    await expect(page).toHaveURL("/");
    await expect(page.getByRole("heading", { level: 1 })).toContainText(
      "Personal finance",
    );
    await page.goto("/workspace");
    await expect(page).toHaveURL(/\/login/);
  } finally {
    await second.close();
  }
});

test("registration, verification gate and reset screens", async ({
  page,
  browserName,
}) => {
  await page.goto("/login?lang=ms");
  await expect(page.getByRole("heading")).toHaveText("Log masuk");
  await page.goto("/forgot-password");
  await checkWidth(page);
  await page.goto("/reset-password/test-placeholder");
  await checkWidth(page);
  await page.goto("/register");
  await checkWidth(page);
  await page.getByLabel("Display name").fill("New member");
  await page
    .getByLabel("Email")
    .fill("registration-" + browserName + "@example.test");
  const password = "sample-" + browserName + "-only";
  await page.getByLabel("New password").fill(password);
  await page.getByLabel("Confirm password").fill(password);
  await page.getByRole("button", { name: "Create account" }).click();
  await expect(page.getByRole("heading")).toHaveText("Verify your email");
  await page.goto("/workspace");
  await expect(page).toHaveURL(/email\/verify/);
  await checkWidth(page);
});
