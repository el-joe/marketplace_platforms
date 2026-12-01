// Small screen, offline, slow network, session expiry and back navigation.
const { test, expect, open, tid, tids, tap, type, expectText, screenText, scrollTo, client, db, LISTING, SONY_PDP, APP } = require('../support/fixtures');

const inViewport = async (page, id) => {
  const box = await tid(page, id).first().boundingBox();
  const vp = page.viewportSize();
  expect(box, id).toBeTruthy();
  expect(box.x, `${id} left`).toBeGreaterThanOrEqual(0);
  expect(box.x + box.width, `${id} right`).toBeLessThanOrEqual(vp.width + 0.5);
  expect(box.y + box.height, `${id} bottom`).toBeLessThanOrEqual(vp.height + 0.5);
};

test.describe('360x640', () => {
  test.use({ viewport: { width: 360, height: 640 } });

  for (const [route, id, locale] of [
    [SONY_PDP, 'pdp.addtocart', 'en'], [SONY_PDP, 'pdp.addtocart', 'ar'], ['/auth/login', 'login.submit', 'en'], ['/auth/signup', 'signup.submit', 'ar'],
    ['/travel/qa-istanbul-city-break-isdxio', 'travel.book', 'en'], ['/classifieds/ad/CL-QAP80001', 'classifieds.ad.inquire', 'ar'], ['/home', 'tab.cart', 'en'],
  ]) {
    test(`${id} stays on screen (${locale})`, async ({ page }) => {
      await open(page, route, { locale });
      await expect(tid(page, id)).toBeAttached();
      await page.waitForTimeout(600);
      await inViewport(page, id);
    });
  }

  test('first run: Continue is reachable', async ({ page }) => {
    await open(page, '/home', { locale: null, site: null });
    await expect(tid(page, 'welcome.continue')).toBeAttached();
    await inViewport(page, 'welcome.continue');
  });

  test('checkout actions stay on screen', async ({ page, api, signedIn }) => {
    await api.addToCart(LISTING.nescafe);
    await signedIn('/cart');
    await expect(tid(page, 'cart.checkout')).toBeAttached();
    await inViewport(page, 'cart.checkout');
    await tap(page, 'cart.checkout');
    await expect(tid(page, 'checkout.address.continue')).toBeAttached();
    await inViewport(page, 'checkout.address.continue');
    await tap(page, 'checkout.address.continue');
    await expect(tid(page, 'checkout.shipping.continue')).toBeAttached();
    await inViewport(page, 'checkout.shipping.continue');
    await tap(page, 'checkout.shipping.continue');
    await expect(tid(page, 'checkout.payment.continue')).toBeAttached();
    await inViewport(page, 'checkout.payment.continue');
  });
});

test.describe('offline and slow network', () => {
  const apiRoute = /localhost:8090\/api\//;

  for (const [from, tab, marker] of [['/home', 'categories', 'category.electronics'], ['/home', 'cart', 'cart.empty']]) {
    test(`going offline then opening ${tab}: Retry or cached content, never a blank screen`, async ({ page, signedIn }) => {
      await signedIn(from);
      await page.waitForTimeout(1000);
      await page.context().route(apiRoute, (r) => r.abort('internetdisconnected'));
      await tap(page, `tab.${tab}`);
      await expect(tid(page, marker).or(tid(page, 'error.retry')).first()).toBeAttached();
      await page.context().unroute(apiRoute);
      if (await tid(page, 'error.retry').count()) await tap(page, 'error.retry');
      await expect(tid(page, marker)).toBeAttached();
    });
  }

  for (const [route, marker] of [
    ['/account/orders', 'orders.filter.all'], ['/account/wallet', 'wallet.redeem'], ['/account/addresses', 'account.addresses.add'],
    ['/travel', 'travel.cat.all'], ['/classifieds', 'classifieds.section.qa-property'], ['/live', 'live.search'], ['/marketers', 'marketers.type.all'], ['/gift-cards', 'giftstore.redeem'],
  ]) {
    test(`${route} offline shows Retry and recovers`, async ({ page, signedIn }) => {
      // Let session restore and country calls through; fail the screen's own data.
      let offline = true;
      await page.context().route(apiRoute, (r) => (offline && !/auth\/me|countries|currencies/.test(r.request().url()) ? r.abort('internetdisconnected') : r.continue()));
      await signedIn(route);
      await expect(tid(page, 'error.retry').first()).toBeAttached();
      offline = false;
      await tap(page, 'error.retry');
      await expect(tid(page, marker)).toBeAttached();
    });
  }

  test('a very slow API never shows an empty state first', async ({ page, signedIn }) => {
    await page.context().route(apiRoute, async (r) => { await new Promise((s) => setTimeout(s, 3000)); await r.continue(); });
    await signedIn('/account/orders');
    await page.waitForTimeout(4000);
    expect(await screenText(page)).not.toMatch(/No orders|Something went wrong/);
    await expect(tid(page, 'orders.filter.all')).toBeAttached();
  });

  test('a double tap on Add to cart adds one item', async ({ page, account, api, signedIn }) => {
    await page.context().route(/\/cart\/items$/, async (r) => { await new Promise((s) => setTimeout(s, 1500)); await r.continue(); });
    await signedIn(SONY_PDP);
    await tap(page, 'pdp.addtocart');
    await tid(page, 'pdp.addtocart').click({ force: true, timeout: 2000 }).catch(() => {});
    await expect(tid(page, 'added.sheet')).toBeAttached();
    expect(db('state', account.email).cartQty).toBe(1);
  });
});

test.describe('session expiry', () => {
  test('a session that dies during checkout sends the user to login, not an error loop', async ({ page, throwaway }) => {
    test.fail(true, 'BUG-019: tokens are cleared but checkout stays on "Unauthenticated." + Retry; no redirect to login');
    const api = client(throwaway);
    await api.addToCart(LISTING.nescafe);
    await open(page, '/cart', { user: throwaway });
    await tap(page, 'cart.checkout');
    await expect(tid(page, 'checkout.address.continue')).toBeAttached();
    await api.call('POST', '/auth/refresh-token', { refresh_token: throwaway.refreshToken });
    await api.call('POST', '/auth/logout');
    await tap(page, 'checkout.address.continue');
    await tap(page, 'checkout.shipping.continue', { timeout: 6000 }).catch(() => {});
    await expect(tid(page, 'login.submit').or(tid(page, 'cart.login')).first()).toBeAttached();
  });
});

test.describe('back navigation', () => {
  test('categories → listing → product → back, back', async ({ page }) => {
    await open(page, '/categories');
    await tap(page, 'category.electronics');
    await scrollTo(page, 'category.electronics.all');
    await tap(page, 'category.electronics.all');
    await tids(page, 'product.').first().click();
    await tap(page, 'pdp.back');
    await expect(tid(page, 'listing.sort')).toBeAttached();
    await tap(page, 'search.back');
    await expect(tid(page, 'categories.search')).toBeAttached();
  });

  test('each tab keeps its own stack and tapping the active tab returns to its root', async ({ page, signedIn }) => {
    await signedIn('/account');
    await tap(page, 'account.wallet');
    await expect(tid(page, 'wallet.redeem')).toBeAttached();
    await tap(page, 'tab.home');
    await tap(page, 'tab.account');
    await expect(tid(page, 'wallet.redeem')).toBeAttached();
    await tap(page, 'tab.account');
    await expect(tid(page, 'account.profile')).toBeAttached();
  });

  test('after placing an order, Back does not return into checkout', async ({ page, api, signedIn }) => {
    test.setTimeout(180_000);
    await api.addToCart(LISTING.nescafe);
    await signedIn('/cart');
    await tap(page, 'cart.checkout');
    await tap(page, 'checkout.address.continue');
    await tap(page, 'checkout.shipping.continue');
    await expect(async () => {
      if (await tid(page, 'checkout.payment.continue').count()) await tap(page, 'checkout.payment.continue', { timeout: 2000 });
      await expect(tid(page, 'checkout.place')).toBeAttached({ timeout: 3000 });
    }).toPass();
    await tap(page, 'checkout.place');
    await expect(tid(page, 'success.continue')).toBeAttached({ timeout: 30_000 });
    await page.goBack();
    await page.waitForTimeout(1500);
    await expect(tid(page, 'checkout.place')).toHaveCount(0);
  });
});
