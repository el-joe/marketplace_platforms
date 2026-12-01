const { test, expect, open, tid, tids, tap, type, expectText, screenText, SONY_PDP, LISTING } = require('../support/fixtures');

const AR = { locale: 'ar' };
const ARABIC = /[؀-ۿ]/;
// English UI strings that must never appear in the Arabic app. Test data must not use these words.
const ENGLISH_UI = /\b(Add to cart|Checkout|My account|Log in|Sign up|Continue|Save|Cancel|Retry|Search|Filter|Sort|Wallet|Orders|Home|Categories|Deals|Cart)\b/;

async function rtlScreen(page, marker) {
  await expect(tid(page, marker)).toBeAttached();
  await expect.poll(() => screenText(page)).toMatch(ARABIC);
  await page.waitForTimeout(500);
  expect(await screenText(page)).not.toMatch(ENGLISH_UI);
}

test.describe('Arabic smoke (guest)', () => {
  for (const [route, marker] of [
    ['/home', 'home.search'], ['/categories', 'categories.search'], ['/deals', 'deals.search'], ['/account', 'account.login'], ['/cart', 'cart.empty'],
    [SONY_PDP, 'pdp.addtocart'], ['/products?category=electronics', 'listing.sort'], ['/search', 'search.input'], ['/auth/login', 'login.submit'], ['/auth/signup', 'signup.submit'],
    ['/classifieds', 'classifieds.section.qa-property'], ['/classifieds/ad/CL-QAP80001', 'classifieds.ad.inquire'], ['/travel', 'travel.cat.all'],
    ['/travel/qa-istanbul-city-break-isdxio', 'travel.book'], ['/marketers', 'marketers.type.all'], ['/marketers/omar-the-tech-guy-profile', 'marketer.chat'],
    ['/live', 'live.search'], ['/gift-cards', 'giftstore.redeem'],
  ]) {
    test(`${route.split('/').slice(0, 3).join('/') || route} is translated`, async ({ page }) => {
      await open(page, route, AR);
      await rtlScreen(page, marker);
    });
  }
});

test.describe('Arabic smoke (signed in)', () => {
  for (const [route, marker] of [
    ['/account', 'account.profile'], ['/account/profile', 'profile.save'], ['/account/addresses', 'account.addresses.add'], ['/account/wallet', 'wallet.redeem'],
    ['/account/gift-cards', 'giftcard.redeem'], ['/account/orders', 'orders.filter.all'], ['/account/payments', 'payments.method.cod'],
    ['/account/security', 'security.delete'], ['/account/tickets/new', 'ticket.submit'], ['/account/my-ads/new', 'adform.submit'], ['/account/qr-code', 'qr.card'],
  ]) {
    test(`${route} is translated`, async ({ page, signedIn }) => {
      await signedIn(route, AR);
      await rtlScreen(page, marker);
    });
  }

  test('checkout runs in Arabic up to the review step', async ({ page, api, signedIn }) => {
    await api.addToCart(LISTING.nescafe);
    await signedIn('/cart', AR);
    await tap(page, 'cart.checkout');
    await tap(page, 'checkout.address.continue');
    await tap(page, 'checkout.shipping.continue');
    await expect(async () => {
      if (await tid(page, 'checkout.payment.continue').count()) await tap(page, 'checkout.payment.continue', { timeout: 2000 });
      await expect(tid(page, 'checkout.place')).toBeAttached({ timeout: 3000 });
    }).toPass();
    await expectText(page, /الدفع عند الاستلام/);
  });
});

test.describe('mirroring and wording', () => {
  test('tab bar and back button are mirrored', async ({ page }) => {
    await open(page, '/home', AR);
    const home = await tid(page, 'tab.home').boundingBox();
    const cart = await tid(page, 'tab.cart').boundingBox();
    expect(home.x).toBeGreaterThan(cart.x);
    await open(page, SONY_PDP, AR);
    const back = await tid(page, 'pdp.back').boundingBox();
    expect(back.x).toBeGreaterThan(390 / 2);
  });

  test('prices use Western digits with the Arabic currency label', async ({ page }) => {
    await open(page, '/products?category=electronics', AR);
    await expectText(page, /1,199 د\.إ/);
    expect(await screenText(page)).not.toMatch(/[٠-٩]/);
  });

  test('the brand is spelled the same way everywhere', async ({ page }) => {
    test.fail(true, 'BUG-018: "نوي" on Categories and gift cards, "ناوي" elsewhere');
    await open(page, '/categories', AR);
    await expectText(page, /المزيد من /);
    expect(await screenText(page)).toMatch(/المزيد من ناوي/);
  });
});
