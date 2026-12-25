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
      target.getByRole("heading", { name: "Browser Owner" }),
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
