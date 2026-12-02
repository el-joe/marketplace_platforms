/**
 * Client notes (30 Nov 2026) — browser checks for the Wave-1 partner (seller) panel changes.
 * Read-only. Auth: the `vendor` project's storage state (VENDOR_TEST_EMAIL / VENDOR_TEST_PASSWORD).
 */
import { test, expect, type Page } from "@playwright/test";

// e.g. E2E_BROWSER_CHANNEL=chrome to run on the installed Google Chrome.
if (process.env.E2E_BROWSER_CHANNEL) {
    test.use({ channel: process.env.E2E_BROWSER_CHANNEL, video: "off" });
}

test.describe.configure({ mode: "parallel" });

async function gotoOk(page: Page, path: string) {
    const response = await page.goto(path);
    expect(response?.status(), `${path} status`).toBeLessThan(400);
    await expect(page).not.toHaveURL(/\/login/);
}

test("M2-28 listing create lets the seller choose the fulfillment model", async ({ page }) => {
    await gotoOk(page, "/listings/create");
    const select = page.locator('select[name="fulfillment_model"]');
    await expect(select).toBeAttached();
    await expect(select.locator('option[value="fbn"]')).toHaveCount(1);
});

test("M2-26 contract history rows have a View contract text action", async ({ page }) => {
    await gotoOk(page, "/contracts/history");
    const rows = page.locator("table tbody tr");
    test.skip((await rows.count()) === 0, "seller has no signed contracts");
    const link = rows.first().locator("a").last();
    const href = await link.getAttribute("href");
    expect(href).toBeTruthy();
    await gotoOk(page, href!);
});

test("M2-23 seller warranty purchases page loads", async ({ page }) => {
    await gotoOk(page, "/warranty-purchases");
});

test("M2-27 size guides page loads", async ({ page }) => {
    await gotoOk(page, "/size-guides");
});
