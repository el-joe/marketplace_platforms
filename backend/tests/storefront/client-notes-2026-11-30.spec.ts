/**
 * Client notes (30 Nov 2026) — storefront browser checks (phone viewport, no login).
 * Needs a running storefront at STOREFRONT_URL (default http://localhost:3000).
 */
import { test, expect } from "@playwright/test";

// e.g. E2E_BROWSER_CHANNEL=chrome to run on the installed Google Chrome.
if (process.env.E2E_BROWSER_CHANNEL) {
    test.use({ channel: process.env.E2E_BROWSER_CHANNEL, video: "off" });
}

test("M1-13 Arabic side menu opens from the right, English from the left", async ({ page }) => {
    for (const [locale, side] of [["uae-ar", "right"], ["uae-en", "left"]] as const) {
        await page.goto(`/${locale}`);
        await page.getByRole("button").filter({ has: page.locator("svg") }).first().click();
        const drawer = page.locator('[role="dialog"]').first();
        await expect(drawer).toBeVisible();
        const box = (await drawer.boundingBox())!;
        const viewport = page.viewportSize()!;
        if (side === "right") {
            expect(Math.round(box.x + box.width), `${locale} drawer right edge`).toBeGreaterThanOrEqual(viewport.width - 2);
        } else {
            expect(Math.round(box.x), `${locale} drawer left edge`).toBeLessThanOrEqual(2);
        }
    }
});

test("M1-08 registration offers only male and female", async ({ page }) => {
    await page.goto("/uae-ar?authDialog=on");
    await page.getByRole("tab", { name: "إنشاء حساب" }).click();
    const radios = page.locator('input[type="radio"][name="gender"]');
    await expect(radios).toHaveCount(2);
    await expect(page.locator('input[type="radio"][name="gender"][value="male"]')).toHaveCount(1);
    await expect(page.locator('input[type="radio"][name="gender"][value="female"]')).toHaveCount(1);
});

test("M2-14 cards never strike through a price equal to the current price", async ({ page }) => {
    await page.goto("/uae-ar");
    const struck = page.locator("del, s, .line-through");
    const count = await struck.count();
    for (let i = 0; i < count; i++) {
        const card = struck.nth(i).locator("xpath=ancestor::*[.//*[contains(@class,'font-bold') or contains(@class,'font-semibold')]][1]");
        const old = (await struck.nth(i).innerText()).replace(/[^\d.]/g, "");
        const text = (await card.innerText()).replace(/,/g, "");
        const prices = (text.match(/\d+(?:\.\d+)?/g) ?? []).filter((p) => p !== old);
        expect(prices.some((p) => Number(p) < Number(old)), `struck ${old} has a lower current price`).toBeTruthy();
    }
});

test("X-01 mobile Categories tab lists categories", async ({ page }) => {
    await page.goto("/uae-ar/category");
    await expect(page.getByText("لا توجد منتجات")).toHaveCount(0);
    await expect(page.getByRole("heading", { name: "الفئات" })).toBeVisible();
    expect(await page.locator('main a[href*="/uae-ar/"]:visible').count()).toBeGreaterThan(3);
});

test("X-03 English Egypt home is not the under-construction page", async ({ page }) => {
    await page.goto("/egy-en");
    await expect(page.getByText(/Under Construction/i)).toHaveCount(0);
});

test("X-05 deals page has its own route (not a category lookup)", async ({ page }) => {
    const response = await page.goto("/uae-ar/deals");
    expect(response?.status()).toBeLessThan(400);
    await expect(page.getByRole("heading").first()).toBeVisible();
});
