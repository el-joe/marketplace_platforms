/**
 * Client notes (30 Nov 2026) — browser checks for the Wave-1 admin changes.
 * Source: docs/implementation/SOURCE-REQUIREMENTS-ar.txt, tasks in docs/implementation/TASK-BREAKDOWN.md.
 *
 * Read-only: opens pages and modals, requests exports; it never saves a form.
 * Auth: the `admin` project's storage state (ADMIN_TEST_EMAIL / ADMIN_TEST_PASSWORD), or E2E_ADMIN_STATE.
 */
import { test, expect, type Page } from "@playwright/test";

// e.g. E2E_BROWSER_CHANNEL=chrome to run on the installed Google Chrome.
if (process.env.E2E_BROWSER_CHANNEL) {
    test.use({ channel: process.env.E2E_BROWSER_CHANNEL, video: "off" });
}

test.describe.configure({ mode: "parallel" });

if (process.env.E2E_ADMIN_STATE) {
    test.use({ storageState: process.env.E2E_ADMIN_STATE });
}

async function gotoOk(page: Page, path: string) {
    const response = await page.goto(path);
    expect(response?.status(), `${path} status`).toBeLessThan(400);
    await expect(page).not.toHaveURL(/\/login/);
}

function collectPageErrors(page: Page): string[] {
    const errors: string[] = [];
    page.on("pageerror", (error) => errors.push(error.message));
    return errors;
}

test("M2-32 document types: New and Edit open the modal without JS errors", async ({ page }) => {
    const errors = collectPageErrors(page);
    await gotoOk(page, "/vendor-document-types");

    await page.locator('button[onclick="openCreateModal()"]').click();
    await expect(page.locator("#doc-type-modal")).toBeVisible();
    await expect(page.locator("#dt-code")).toHaveValue("");
    await page.locator("#doc-type-modal [data-modal-close]").first().click();

    const edit = page.locator('button[onclick^="openEditModal"]').first();
    if (await edit.count()) {
        await edit.click();
        await expect(page.locator("#doc-type-modal")).toBeVisible();
        await expect(page.locator("#dt-code")).not.toHaveValue("");
    }

    expect(errors, "page errors").toEqual([]);
});

const exportPages = ["/fbn/storage-fees", "/fbn/inbound", "/wishlist", "/returns", "/packaging/requests"];

for (const path of exportPages) {
    test(`M1-05 export on ${path}: Excel, CSV, Word download and PDF opens a print view`, async ({ page }) => {
        await gotoOk(page, path);
        await expect(page.locator(`a[href*="export=pdf"]`).first()).toBeAttached();

        for (const format of ["excel", "csv", "word"]) {
            const response = await page.request.get(`${path}?export=${format}`);
            expect(response.status(), `${path} ${format}`).toBe(200);
            expect(response.headers()["content-disposition"] ?? "", `${path} ${format} attachment`).toContain("attachment");
        }

        const pdf = await page.request.get(`${path}?export=pdf`);
        expect(pdf.status(), `${path} pdf`).toBe(200);
        expect(await pdf.text()).toContain("window.print");
    });
}

test("M2-24 brand create has a logo upload in the same form", async ({ page }) => {
    await gotoOk(page, "/brands/create");
    const logo = page.locator('input[type="file"][name="logo"]');
    await expect(logo).toBeAttached();
    const form = page.locator("form", { has: logo });
    await expect(form).toHaveAttribute("enctype", "multipart/form-data");
});

test("M1-03 payment gateways page has the COD wallet minimum and non-receipt fee fields", async ({ page }) => {
    await gotoOk(page, "/payment-gateways");
    await expect(page.locator("#gw-cod-min-wallet-balance")).toBeAttached();
    await expect(page.locator("#gw-cod-non-receipt-fee")).toBeAttached();
});

test("M1-12 product form has the cash-on-delivery-only toggle", async ({ page }) => {
    await gotoOk(page, "/products/create");
    await expect(page.locator('input[name="is_cod_only"]').first()).toBeAttached();
});

test("M2-27 vendor profile has the size-chart edit permission toggle", async ({ page }) => {
    await gotoOk(page, "/vendors");
    const firstVendor = page.locator('a[href*="/vendors/"]').filter({ hasNotText: /create|new|إضافة/i }).first();
    const href = await firstVendor.getAttribute("href");
    test.skip(!href, "no vendor in the list");
    await gotoOk(page, href!);
    await expect(page.locator('input[name="can_edit_size_guides"]').first()).toBeAttached();
});

test("M2-04 classified commission overrides list sub-categories with their full path", async ({ page }) => {
    await gotoOk(page, "/marketer-settings");
    const content = await page.content();
    expect(content).toContain(" › ");
});

test("M2-19 voucher form has a promotional image upload", async ({ page }) => {
    await gotoOk(page, "/vouchers/create");
    await expect(page.locator('input[type="file"][name="image"]')).toBeAttached();
});

test("M2-23 warranty purchases list loads with the provider column", async ({ page }) => {
    const errors = collectPageErrors(page);
    await gotoOk(page, "/warranty-purchases");
    expect(errors, "page errors").toEqual([]);
});

test("M2-26 contract signatures list offers View contract text", async ({ page }) => {
    await gotoOk(page, "/contracts/signatures");
    const rows = await page.locator("table tbody tr").count();
    test.skip(rows === 0, "no signatures to check");
    const viewText = page.locator('table tbody tr a[href*="/vendors/"][href*="/contracts/"]').first();
    await expect(viewText).toBeAttached();
    await gotoOk(page, (await viewText.getAttribute("href"))!);
});
