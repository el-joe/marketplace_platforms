const { test, expect, open, tid, tids, tap, type, expectText, watchApi } = require('../support/fixtures');

async function openSearch(page) {
  await open(page, '/search');
  await expect(tid(page, 'search.input')).toBeAttached();
}

test.describe('search', () => {
  test('typing shows suggestions and a product row opens the PDP', async ({ page }) => {
    await openSearch(page);
    await type(page, 'search.input', 'sony');
    await expect(tid(page, 'search.product.0')).toBeAttached();
    await tap(page, 'search.product.0');
    await expect(tid(page, 'pdp.addtocart')).toBeAttached();
  });

  test('submitting shows results, and the term is kept as a recent search', async ({ page }) => {
    const calls = watchApi(page);
    await openSearch(page);
    await type(page, 'search.input', 'sony');
    await page.keyboard.press('Enter');
    await expect(tid(page, 'listing.sort')).toBeAttached();
    await expectText(page, /Sony WH-1000XM5/);
    expect(calls.some((c) => c.path.endsWith('/search') && c.query.includes('q=sony') && c.status === 200)).toBeTruthy();
    await tap(page, 'search.back');
    if (await tid(page, 'search.clear').count()) await tap(page, 'search.clear');
    await expect(tid(page, 'search.recent.0')).toBeAttached();
    await expectText(page, /sony/);
  });

  test('recent searches can be cleared', async ({ page }) => {
    await openSearch(page);
    await type(page, 'search.input', 'sony');
    await page.keyboard.press('Enter');
    await expect(tid(page, 'listing.sort')).toBeAttached();
    await page.goto(`${require('../support/app').APP}/#/search`);
    await page.reload();
    await tap(page, 'search.recent.clear');
    await expect(tid(page, 'search.recent.0')).toHaveCount(0);
  });

  test('a query with no match shows the empty state', async ({ page }) => {
    await openSearch(page);
    await type(page, 'search.input', 'qxzv none');
    await page.keyboard.press('Enter');
    await expectText(page, /No results found/);
  });

  test('the result count is grammatical for one result', async ({ page }) => {
    test.fail(true, 'BUG-007: "1 results" (no plural form)');
    await open(page, '/products?category=electronics');
    await expectText(page, /\b1 result\b/);
  });

  test('an Arabic query returns results', async ({ page }) => {
    await open(page, '/search', { locale: 'ar' });
    await type(page, 'search.input', 'سوني');
    await page.keyboard.press('Enter');
    await expectText(page, /سماعات سوني/);
  });
});
