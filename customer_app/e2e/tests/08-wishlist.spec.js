const { test, expect, tid, tids, tap, type, expectText, db, SONY_PDP, LISTING, APP } = require('../support/fixtures');

test.describe.configure({ mode: 'serial' }); // one wishlist per customer

test('heart on the PDP saves, the wishlist shows it, and the heart removes it', async ({ page, account, signedIn }) => {
  await signedIn(SONY_PDP);
  const [res] = await Promise.all([page.waitForResponse((r) => r.url().includes('/wishlist/items') && r.request().method() === 'POST'), tap(page, 'pdp.wishlist')]);
  expect(res.status()).toBeLessThan(300);
  await page.goto(`${APP}/#/account/wishlist`);
  await page.reload();
  await expect(tid(page, `product.${LISTING.sony}`)).toBeAttached();
  await tap(page, `product.${LISTING.sony}.wishlist`);
  await expect(tid(page, 'wishlist.empty.cta')).toBeAttached();
  await expect.poll(() => db('state', account.email).wishlist).toBe(0);
});

test('moving a wishlist item to the cart removes it from the wishlist', async ({ page, account, api, signedIn }) => {
  await signedIn('/products?category=electronics');
  await Promise.all([page.waitForResponse((r) => r.url().includes('/wishlist/items') && r.request().method() === 'POST'), tap(page, `product.${LISTING.sony}.wishlist`)]);
  await page.goto(`${APP}/#/account/wishlist`);
  await page.reload();
  await tap(page, `product.${LISTING.sony}.quickadd`);
  await tap(page, 'added.continue');
  await expect.poll(() => db('state', account.email).cartQty).toBe(1);
  await expect.poll(() => db('state', account.email).wishlist).toBe(0);
  await expect(tid(page, 'wishlist.empty.cta')).toBeAttached();
});

test('a new list can be created', async ({ page, signedIn }) => {
  await signedIn('/account/wishlist');
  await tap(page, 'wishlist.newlist');
  const name = `QA ${Date.now().toString(36)}`;
  await type(page, 'wishlist.newlist.name', name);
  await tap(page, 'wishlist.newlist.create');
  await expectText(page, new RegExp(name));
});

test('the empty wishlist leads back to shopping', async ({ page, signedIn }) => {
  await signedIn('/account/wishlist');
  await tap(page, 'wishlist.empty.cta');
  await expect(tid(page, 'home.search')).toBeAttached();
});
