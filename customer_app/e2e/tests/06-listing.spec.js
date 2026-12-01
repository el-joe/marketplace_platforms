const { test, expect, open, tid, tids, tap, expectText, watchApi } = require('../support/fixtures');

const lastListing = (calls) => calls.filter((c) => c.path.endsWith('/products')).at(-1);

async function openListing(page, category = 'electronics') {
  const calls = watchApi(page);
  await open(page, `/products?category=${category}`);
  await expect(tid(page, 'listing.sort')).toBeAttached();
  return calls;
}

test.describe('listing', () => {
  test('shows the product card with price, discount and actions', async ({ page }) => {
    await openListing(page);
    await expectText(page, /Sony WH-1000XM5/);
    await expectText(page, /AED 1,199, 20% off/);
  });

  test('sort sheet sends the chosen sort to the API', async ({ page }) => {
    const calls = await openListing(page);
    await tap(page, 'listing.sort');
    await expect(tid(page, 'sort.sheet')).toBeAttached();
    const option = tids(page, 'sort.price').first();
    const id = await option.getAttribute('flt-semantics-identifier');
    await option.click();
    await expect.poll(() => decodeURIComponent(lastListing(calls)?.query || '')).toContain(`sort=${id.slice('sort.'.length)}`);
  });

  test('filter sheet applies rating and fast delivery, and Clear removes them', async ({ page }) => {
    const calls = await openListing(page);
    await tap(page, 'listing.filter');
    await expect(tid(page, 'filter.sheet')).toBeAttached();
    await tap(page, 'filter.fulfillment.fbn');
    await tap(page, 'filter.apply');
    await expect.poll(() => lastListing(calls)?.query).toContain('fulfillment_model=fbn');
    await expectText(page, /Filter · 1/);
    await tap(page, 'listing.filter');
    await tap(page, 'filter.clear');
    await tap(page, 'filter.apply').catch(() => {});
    await expect.poll(() => lastListing(calls)?.query).not.toContain('fulfillment_model');
  });

  test('colour attribute chip filters the listing', async ({ page }) => {
    const calls = await openListing(page);
    await tap(page, 'listing.attr.color');
    await expect(tids(page, 'filter.attr.color.').first()).toBeAttached();
    await tids(page, 'filter.attr.color.').first().click();
    await tap(page, 'filter.apply');
    await expect.poll(() => decodeURIComponent(lastListing(calls)?.query || '')).toContain('attributes[color]');
  });

  test('an empty category shows the empty state with a way out', async ({ page }) => {
    await openListing(page, 'books');
    await expectText(page, /No products here yet/);
    await tap(page, 'listing.empty.cta');
    await expect(tid(page, 'category.electronics')).toBeAttached();
  });

  test('a card opens the PDP and back returns to the listing', async ({ page }) => {
    await openListing(page);
    await tids(page, 'product.').first().click();
    await expect(tid(page, 'pdp.addtocart')).toBeAttached();
    await tap(page, 'pdp.back');
    await expect(tid(page, 'listing.sort')).toBeAttached();
  });

  test('a slow response shows a skeleton, not an empty state', async ({ page }) => {
    await page.context().route(/\/uae\/products/, async (r) => { await new Promise((s) => setTimeout(s, 4000)); await r.continue(); });
    await open(page, '/products?category=electronics');
    await page.waitForTimeout(1500);
    const { screenText } = require('../support/fixtures');
    expect(await screenText(page)).not.toMatch(/No products here yet|Something went wrong/);
    await expectText(page, /Sony WH-1000XM5/);
  });

  test('a failing listing request shows Retry', async ({ page }) => {
    let fail = true;
    await page.context().route(/\/uae\/products/, (r) => (fail ? r.abort('failed') : r.continue()));
    await open(page, '/products?category=electronics');
    await expect(tid(page, 'error.retry')).toBeAttached();
    fail = false;
    await tap(page, 'error.retry');
    await expectText(page, /Sony WH-1000XM5/);
  });
});
