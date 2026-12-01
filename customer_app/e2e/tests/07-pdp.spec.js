const { test, expect, open, tid, tids, tap, expectText, screenText, scrollTo, watchApi, SONY_PDP, APP } = require('../support/fixtures');

test.describe('product page', () => {
  test('shows brand, title, price with discount, delivery and stock rows', async ({ page }) => {
    await open(page, SONY_PDP);
    await expect(tid(page, 'pdp.price')).toBeAttached();
    await expectText(page, /Sony WH-1000XM5/);
    await expectText(page, /AED 1,199, 20% off/);
    await expectText(page, /Free delivery/);
    await expectText(page, /Get it /);
    await expectNoBrand(page);
  });

  async function expectNoBrand(page) {
    expect(await screenText(page)).not.toMatch(/noon|نون/i);
  }

  // The local catalogue has one stocked variant, so switching to a second one is
  // covered only as "an out-of-stock variant cannot be picked".
  test('the out-of-stock colour variant is shown disabled', async ({ page }) => {
    await open(page, SONY_PDP);
    await scrollTo(page, 'pdp.variants');
    await expectText(page, /Color: Silver/);
    const black = tids(page, 'pdp.variant.').filter({ hasText: 'Black' });
    await expect(black).toHaveAttribute('aria-disabled', 'true');
    await black.click({ force: true });
    await expectText(page, /Color: Silver/);
  });

  test('add to cart as a guest creates a guest cart and View cart opens it', async ({ page }) => {
    const calls = watchApi(page);
    await open(page, SONY_PDP);
    await tap(page, 'pdp.addtocart');
    await expect(tid(page, 'added.sheet')).toBeAttached();
    await expectText(page, /Added to cart/);
    expect(calls.find((c) => c.path.endsWith('/cart/items'))?.status).toBe(201);
    await tap(page, 'added.viewcart');
    await expect(tid(page, 'cart.checkout')).toBeAttached();
    await expect(tids(page, 'cart.item.').first()).toBeAttached();
  });

  test('the quantity picker changes what is added', async ({ page }) => {
    await open(page, SONY_PDP);
    await tap(page, 'pdp.qty');
    await tap(page, 'qty.3');
    const [req] = await Promise.all([page.waitForRequest((r) => r.url().includes('/cart/items') && r.method() === 'POST'), tap(page, 'pdp.addtocart')]);
    expect(req.postDataJSON().quantity).toBe(3);
  });

  test('a guest tapping the heart is asked to log in', async ({ page }) => {
    await open(page, SONY_PDP);
    await tap(page, 'pdp.wishlist');
    await expect(tid(page, 'login.submit')).toBeAttached();
  });

  test('share copies a link to the clipboard', async ({ page, context }) => {
    await context.grantPermissions(['clipboard-read', 'clipboard-write']);
    await open(page, SONY_PDP);
    await page.evaluate(() => { navigator.share = undefined; });
    await tap(page, 'pdp.share');
    await expect.poll(() => page.evaluate(() => navigator.clipboard.readText())).toContain('1c6a7c66');
  });

  test('sections further down are reachable', async ({ page }) => {
    await open(page, SONY_PDP);
    await scrollTo(page, 'pdp.assurance');
    await expectText(page, /Cash on delivery available/);
  });

  test('an unknown product shows an error with back and Retry', async ({ page }) => {
    await open(page, '/p/nope');
    await expect(tid(page, 'error.retry')).toBeAttached();
    await expect(tid(page, 'pdp.back')).toBeAttached();
    await tap(page, 'pdp.back');
    await expect(tid(page, 'home.search')).toBeAttached();
  });

  test('back on a deep-linked product goes home', async ({ page }) => {
    await open(page, SONY_PDP);
    await tap(page, 'pdp.back');
    await expect(tid(page, 'home.search')).toBeAttached();
  });

  test('the seller page is not left as a developer placeholder', async ({ page }) => {
    test.fail(true, 'BUG-004: seller route shows "This screen is being built (P5)"');
    await open(page, '/vendors/any');
    await expectText(page, /Seller/);
    expect(await screenText(page)).not.toMatch(/being built|\(P5\)/);
  });

  test('an unknown route shows a proper not-found page', async ({ page }) => {
    test.fail(true, 'BUG-005: 404 page says "Coming soon / This screen is being built (404)" and prints the raw path');
    await open(page, '/zzz');
    await expectText(page, /Not found/);
    expect(await screenText(page)).not.toMatch(/being built|path:/);
  });
});
