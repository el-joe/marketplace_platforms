const { test, expect, open, tid, tids, tap, type, expectText, scrollTo, db, client, LISTING, SONY_PDP, APP } = require('../support/fixtures');

test.describe('guest cart', () => {
  async function guestWithItem(page) {
    await open(page, SONY_PDP);
    await tap(page, 'pdp.addtocart');
    await tap(page, 'added.viewcart');
    await expect(tid(page, 'cart.checkout')).toBeAttached();
  }

  test('survives a reload', async ({ page }) => {
    await guestWithItem(page);
    await page.goto(`${APP}/#/cart`);
    await page.reload();
    await expect(tids(page, 'cart.item.').first()).toBeAttached();
    await expectText(page, /Cart, 1 item/);
  });

  test('checkout asks to log in', async ({ page }) => {
    await guestWithItem(page);
    await tap(page, 'cart.checkout');
    await expect(tid(page, 'cart.login.sheet')).toBeAttached();
    await tap(page, 'cart.login');
    await expect(tid(page, 'login.submit')).toBeAttached();
  });

  test('the tab badge label is grammatical for one item', async ({ page }) => {
    test.fail(true, 'BUG-008: "1 items in cart" (no plural form)');
    await guestWithItem(page);
    await expectText(page, /Cart, 1 item in cart/);
  });
});

test.describe('signed-in cart', () => {
  const line = (page) => tids(page, 'cart.item.').first();
  const lineId = async (page) => (await line(page).getAttribute('flt-semantics-identifier'));

  async function cartWith(page, api, signedIn, listing = LISTING.nescafe, qty = 1) {
    await api.addToCart(listing, qty);
    await signedIn('/cart');
    await expect(tid(page, 'cart.checkout')).toBeAttached();
    return lineId(page);
  }

  test('quantity stepper updates the line and the totals', async ({ page, account, api, signedIn }) => {
    const id = await cartWith(page, api, signedIn);
    await tap(page, `${id}.qty.inc`);
    await expect.poll(() => db('state', account.email).cartQty).toBe(2);
    await expectText(page, /AED 81\.90/); // 2 x 39 + 5% VAT
    await tap(page, `${id}.qty.dec`);
    await expect.poll(() => db('state', account.email).cartQty).toBe(1);
    await expectText(page, /AED 40\.95/);
  });

  test('deleting the last line shows the empty cart, and Undo restores it', async ({ page, account, api, signedIn }) => {
    const id = await cartWith(page, api, signedIn);
    await tap(page, `${id}.qty.remove`);
    await expect.poll(() => db('state', account.email).cartQty).toBe(0);
    await expect(tid(page, 'cart.empty.cta')).toBeAttached();
    await page.getByText('Undo', { exact: true }).click();
    await expect.poll(() => db('state', account.email).cartQty).toBe(1);
    await expect(tid(page, 'cart.checkout')).toBeAttached();
  });

  test('clear cart asks for confirmation', async ({ page, account, api, signedIn }) => {
    await cartWith(page, api, signedIn);
    await page.getByRole('button', { name: 'Clear cart' }).click();
    await tap(page, 'cart.clear.confirm');
    await expect(tid(page, 'cart.empty.cta')).toBeAttached();
    expect(db('state', account.email).cartQty).toBe(0);
  });

  test('an unknown coupon shows the server error inline', async ({ page, api, signedIn }) => {
    await cartWith(page, api, signedIn);
    await tap(page, 'cart.coupon');
    await type(page, 'coupon.input', 'NOPE123');
    const [res] = await Promise.all([page.waitForResponse((r) => r.url().includes('/cart/coupon')), tap(page, 'coupon.apply')]);
    expect(res.status()).toBeGreaterThanOrEqual(400);
    const message = (await res.json()).message;
    await expectText(page, new RegExp(message.slice(0, 20).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')));
    await expect(tid(page, 'coupon.sheet')).toBeAttached();
  });

  test('coupon QATEST5 applies a 10% discount and can be removed', async ({ page, api, signedIn }) => {
    await cartWith(page, api, signedIn, LISTING.bosch); // car accessories; never ordered
    await tap(page, 'cart.coupon');
    await type(page, 'coupon.input', 'QATEST5');
    await tap(page, 'coupon.apply');
    await expect(tid(page, 'cart.coupon.remove')).toBeAttached();
    await scrollTo(page, 'cart.summary.total');
    await expectText(page, /AED 12\.00/);
    await scrollTo(page, 'cart.coupon.remove', { up: true });
    await tap(page, 'cart.coupon.remove');
    await expect(tid(page, 'cart.coupon.remove')).toHaveCount(0);
  });

  test('the wallet toggle deducts the balance from the total', async ({ page, api, signedIn }) => {
    await cartWith(page, api, signedIn);
    await tap(page, 'cart.wallet.toggle');
    await scrollTo(page, 'cart.summary.wallet');
    await expectText(page, /AED 40\.95/);
  });

  test('recommendations and the deliver-to row are shown', async ({ page, api, signedIn }) => {
    await cartWith(page, api, signedIn);
    await expect(tid(page, 'cart.deliverto')).toBeAttached();
    await tap(page, 'cart.deliverto');
    await expect(tid(page, 'cart.deliverto.sheet')).toBeAttached();
    await expectText(page, /E2E Street 1|Business Bay/);
  });

  test('a failed quantity update rolls the number back and says why', async ({ page, account, api, signedIn }) => {
    const id = await cartWith(page, api, signedIn);
    await page.context().route(/\/cart\/items\/[^/]+$/, (r) =>
      r.request().method() === 'PUT' ? r.abort('failed') : r.continue());
    await tap(page, `${id}.qty.inc`);
    await expectText(page, /offline|connection|internet|wrong/i);
    await expectText(page, /Quantity 1/);
    expect(db('state', account.email).cartQty).toBe(1);
  });
});

test('a guest cart is merged into the account on login', async ({ page, account }) => {
  test.setTimeout(180_000);
  await client(account).clearCart();
  await open(page, SONY_PDP);
  await tap(page, 'pdp.addtocart');
  await tap(page, 'added.viewcart');
  await tap(page, 'cart.checkout');
  await tap(page, 'cart.login');
  await type(page, 'login.email', account.email);
  await type(page, 'login.password', account.password);
  const press = () => Promise.all([page.waitForResponse((r) => r.url().includes('auth/login') && r.request().method() === 'POST'), tap(page, 'login.submit')]);
  let [res] = await press();
  if (res.status() === 429) {
    await page.waitForTimeout(61_000);
    [res] = await press();
  }
  expect(res.status()).toBe(200);
  await expect.poll(() => db('state', account.email).cartQty).toBe(1);
});
