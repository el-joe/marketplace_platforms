const { test, expect, open, tid, tids, tap, expectText, scrollTo } = require('../support/fixtures');

test.describe('categories', () => {
  test('shows the tile grid and the other Nawy services', async ({ page }) => {
    await open(page, '/categories');
    await expect(tid(page, 'category.electronics')).toBeAttached();
    for (const s of ['classifieds', 'travel', 'marketers', 'live', 'giftcards', 'deals']) await expect(tid(page, `categories.service.${s}`)).toBeAttached();
  });

  test('a tile expands inline and View all opens the listing', async ({ page }) => {
    await open(page, '/categories');
    await tap(page, 'category.electronics');
    await expect(tids(page, 'category.electronics.').first()).toBeAttached();
    await scrollTo(page, 'category.electronics.all');
    await tap(page, 'category.electronics.all');
    await expect(tid(page, 'listing.sort')).toBeAttached();
    await expectText(page, /Sony WH-1000XM5/);
    await tap(page, 'search.back');
    await expect(tid(page, 'categories.search')).toBeAttached();
    // The expanded state and scroll position are kept.
    await expect(tid(page, 'category.electronics.all')).toBeAttached();
  });

  test('tapping an expanded tile again collapses it', async ({ page }) => {
    await open(page, '/categories');
    await tap(page, 'category.electronics');
    await expect(tids(page, 'category.electronics.').first()).toBeAttached();
    await tap(page, 'category.electronics');
    await expect(tids(page, 'category.electronics.')).toHaveCount(0);
  });

  for (const [service, marker] of [['giftcards', 'giftstore.redeem'], ['classifieds', 'classifieds.search'], ['travel', 'travel.search']]) {
    test(`service ${service} opens`, async ({ page }) => {
      await open(page, '/categories');
      await tap(page, `categories.service.${service}`);
      await expect(tid(page, marker)).toBeAttached();
    });
  }

  test('a failing request shows Retry', async ({ page }) => {
    let fail = true;
    await page.context().route(/categories\/browse/, (r) => (fail ? r.abort('failed') : r.continue()));
    await open(page, '/categories');
    await expect(tid(page, 'error.retry')).toBeAttached();
    fail = false;
    await tap(page, 'error.retry');
    await expect(tid(page, 'category.electronics')).toBeAttached();
  });
});
