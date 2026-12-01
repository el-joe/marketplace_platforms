const { test, expect, tid, tids, tap, type, expectText, screenText, scrollTo, db, client, LISTING, SONY_PDP, APP } = require('../support/fixtures');


async function toPayment(page, api, signedIn, listing = LISTING.nescafe, qty = 1) {
  await api.addToCart(listing, qty);
  await signedIn('/cart');
  await tap(page, 'cart.checkout');
  await tap(page, 'checkout.address.continue');
  await tap(page, 'checkout.shipping.continue');
  await expect(tid(page, 'checkout.gateway.cod')).toBeAttached();
}

async function place(page) {
  const press = async () => {
    const [res] = await Promise.all([
      page.waitForResponse((r) => r.url().includes('checkout/place-order') && r.request().method() === 'POST'),
      tap(page, 'checkout.place'),
    ]);
    return res;
  };
  let res = await press();
  if (res.status() === 429) {
    await page.waitForTimeout(61_000);
    res = await press();
  }
  return res;
}

/** "Review order" is disabled while the preview for a new payment choice loads. */
async function toReview(page) {
  await expect(async () => {
    if (await tid(page, 'checkout.payment.continue').count()) await tap(page, 'checkout.payment.continue', { timeout: 2000 });
    await expect(tid(page, 'checkout.place')).toBeAttached({ timeout: 3000 });
  }).toPass({ timeout: 30_000 });
}

const orderNumber = async (page) => {
  await expect(tid(page, 'success.number')).toBeAttached();
  return (await screenText(page)).match(/NAWY-\d{8}-[A-Z0-9]+/)[0];
};

test('COD checkout places an order and clears the cart', async ({ page, account, api, signedIn }) => {
  test.setTimeout(180_000);
  await toPayment(page, api, signedIn);
  await tap(page, 'checkout.gateway.cod');
  await toReview(page);
  await expect(tid(page, 'checkout.review.address')).toBeAttached();
  await expectText(page, /Cash on Delivery/);
  await expectText(page, /AED 40\.95/);
  const res = await place(page);
  expect(res.status(), await res.text()).toBe(201);
  const number = await orderNumber(page);
  expect(db('order', account.email, number)).toMatchObject({ payment_method: 'cod', total: 40.95 });
  expect(db('state', account.email).cartQty).toBe(0);
  await expectText(page, /Cash on delivery/);
  await tap(page, 'success.track');
  await expect(tid(page, 'order.status')).toBeAttached();
  await expectText(page, new RegExp(number));
});

test('wallet payment charges the wallet', async ({ page, account, api, signedIn }) => {
  test.setTimeout(180_000);
  const before = db('state', account.email).wallet;
  await toPayment(page, api, signedIn);
  await tap(page, 'checkout.gateway.wallet');
  await toReview(page);
  await expect(tid(page, 'checkout.place')).toBeAttached();
  const res = await place(page);
  expect(res.status(), await res.text()).toBe(201);
  const number = await orderNumber(page);
  expect(db('state', account.email).wallet).toBeCloseTo(before - 40.95, 2);
  expect(db('order', account.email, number).payment_status).toBe('captured');
});

test('the wallet toggle can cover the whole of a COD order', async ({ page, account, api, signedIn }) => {
  test.setTimeout(180_000);
  const before = db('state', account.email).wallet;
  await toPayment(page, api, signedIn);
  await tap(page, 'checkout.wallet.toggle');
  await tap(page, 'checkout.gateway.cod');
  await toReview(page);
  await scrollTo(page, 'checkout.summary.wallet');
  const res = await place(page);
  expect(res.status(), await res.text()).toBe(201);
  const number = await orderNumber(page);
  expect(db('order', account.email, number).wallet).toBeCloseTo(40.95, 2);
  expect(db('state', account.email).wallet).toBeCloseTo(before - 40.95, 2);
});

test('part-wallet + COD must not be offered and then rejected at "Place order"', async ({ page, api, signedIn, throwaway }) => {
  test.fail(true, 'BUG-002: partial wallet + COD is accepted through checkout, then place-order returns 422');
  // A throwaway customer keeps the balance (AED 500) below the AED 1,258.95 total.
  const own = client(throwaway);
  await own.addToCart(LISTING.sony);
  await require('../support/app').open(page, '/cart', { user: throwaway });
  await tap(page, 'cart.checkout');
  await tap(page, 'checkout.address.continue');
  await tap(page, 'checkout.shipping.continue');
  await tap(page, 'checkout.wallet.toggle');
  await tap(page, 'checkout.gateway.cod');
  await toReview(page);
  const res = await place(page);
  expect(res.status(), await res.text()).toBe(201);
});

test('wallet credit used as payment is not announced as a saving', async ({ page, api, signedIn }) => {
  test.fail(true, 'BUG-003: the review bar says "You save AED …" for money taken from the wallet');
  await toPayment(page, api, signedIn);
  await tap(page, 'checkout.wallet.toggle');
  await toReview(page);
  await expectText(page, /Total to pay/);
  expect(await screenText(page)).not.toMatch(/You save/);
});

test('a gift card can be redeemed from the payment step', async ({ page, account, api, signedIn }) => {
  test.fail(true, 'BUG-001: the checkout redeem sheet has no PIN field and sends no PIN, so every redemption is rejected');
  const before = db('state', account.email).wallet;
  await toPayment(page, api, signedIn);
  await tap(page, 'checkout.giftcard');
  await type(page, 'giftcard.code', account.giftCard);
  if (await tid(page, 'giftcard.pin').count()) await type(page, 'giftcard.pin', account.giftPin);
  const [res] = await Promise.all([page.waitForResponse((r) => r.url().includes('redeem-gift-card')), tap(page, 'giftcard.redeem')]);
  expect(res.status(), JSON.stringify(await res.json().catch(() => ''))).toBe(200);
  expect(db('state', account.email).wallet).toBeCloseTo(before + 25, 2);
});

test('an address can be added during checkout, with validation first', async ({ page, account, api, signedIn }) => {
  await api.addToCart(LISTING.nescafe);
  await signedIn('/cart');
  await tap(page, 'cart.checkout');
  await tap(page, 'checkout.address.add');
  await expect(tid(page, 'address.save')).toBeAttached();
  await tap(page, 'address.save');
  await expectText(page, /required|Enter|Choose/i);
  expect(db('state', account.email).addresses).toBe(1);

  await type(page, 'address.name', 'QA Receiver');
  await type(page, 'address.phone', '+971509999999');
  await tap(page, 'address.city');
  await page.locator('[flt-semantics-identifier^="address.city."]:not([flt-semantics-identifier^="address.city.sheet"])').first().click();
  await expect(tid(page, 'address.city.sheet')).toHaveCount(0);
  await scrollTo(page, 'address.area');
  await type(page, 'address.area', 'Marina');
  await scrollTo(page, 'address.street');
  await type(page, 'address.street', 'QA Street 9');
  await tap(page, 'address.save');
  await expect.poll(() => db('state', account.email).addresses).toBe(2);
  await expectText(page, /QA Street 9/);
});

test('a failed place order keeps the review and offers Retry', async ({ page, account, api, signedIn }) => {
  test.setTimeout(180_000);
  const before = db('state', account.email).orders;
  let failures = 1;
  const keys = [];
  await page.context().route(/checkout\/place-order/, (r) => {
    if (r.request().method() !== 'POST') return r.continue();
    keys.push(r.request().postDataJSON().idempotency_key);
    return failures-- > 0 ? r.abort('failed') : r.continue();
  });
  await toPayment(page, api, signedIn);
  await tap(page, 'checkout.gateway.cod');
  await toReview(page);
  await tap(page, 'checkout.place');
  await expect(tid(page, 'checkout.error')).toBeAttached();
  expect(db('state', account.email).orders).toBe(before);
  const [res] = await Promise.all([page.waitForResponse((r) => r.url().includes('place-order') && r.request().method() === 'POST'), tap(page, 'checkout.retry')]);
  if (res.status() !== 429) {
    expect(res.status()).toBe(201);
    await expect(tid(page, 'success.number')).toBeAttached();
  }
  expect(new Set(keys).size, 'a network retry reuses the idempotency key').toBe(1);
});

test('browser back from the review step returns to payment, not out of checkout', async ({ page, api, signedIn }) => {
  await toPayment(page, api, signedIn);
  await tap(page, 'checkout.gateway.cod');
  await toReview(page);
  await expect(tid(page, 'checkout.place')).toBeAttached();
  await tap(page, 'checkout.back');
  await expect(tid(page, 'checkout.gateway.cod')).toBeAttached();
  await tap(page, 'checkout.back');
  await expect(tid(page, 'checkout.shipping.continue')).toBeAttached();
});

test('chatting does not use up the place-order limit (backend)', async ({ throwaway }) => {
  test.fail(true, 'BUG-023: throttle counters are shared per customer, so 5 chat messages make the first place-order a 429');
  const api = client(throwaway);
  const chat = (await api.call('POST', '/chats', { marketer_slug: 'yasmin-style-profile' })).data;
  for (let i = 0; i < 5; i++) await api.call('POST', `/chats/${chat.id}/messages`, { body: 'qa e2e', message: 'qa e2e' });
  await api.addToCart(LISTING.nescafe);
  const cod = (await api.call('GET', '/payment-gateways')).data.gateways.find((g) => g.gateway_code === 'cod');
  const res = await api.call('POST', '/checkout/place-order', { address_id: throwaway.addressId, country_payment_gateway_id: cod.id, idempotency_key: `e2e-thr-${Date.now()}` }, { ok: false });
  expect(res.status).toBe(201);
});
