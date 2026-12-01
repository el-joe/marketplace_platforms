// Gift-card store and the PLAN §13 (G54) rules: nothing is handed out before payment.
const { test, expect, open, tid, tids, tap, type, expectText, screenText, scrollTo, watchApi, db, client, APP } = require('../support/fixtures');
const { execFileSync } = require('child_process');
const path = require('path');

const posted = (page, re) => page.waitForResponse((r) => re.test(r.url()) && r.request().method() === 'POST');

/** Buy an AED 50 store card by bank transfer through the API (payment stays pending). */
async function buyUnpaid(user) {
  const api = client(user);
  const batches = (await api.call('GET', '/gift-card-store/available?currency_code=AED')).data;
  const batch = (batches.items || batches.batches || batches).find((b) => Number(b.amount) === 50);
  const gateway = (await api.call('GET', '/payment-gateways')).data.gateways.find((g) => g.gateway_code === 'bank_transfer');
  const res = await api.call('POST', '/gift-card-store/purchase', { gift_card_batch_id: batch.id || batch.gift_card_batch_id, quantity: 1, country_payment_gateway_id: gateway.id });
  return { api, purchase: res.data.purchases[0] };
}

test('buying with the wallet charges it and shows a masked code that can be revealed', async ({ page, throwaway }) => {
  await open(page, '/gift-cards', { user: throwaway });
  const before = db('state', throwaway.email).wallet;
  await tap(page, 'giftstore.amount.50');
  await tap(page, 'giftstore.buy.gateway.wallet');
  const bought = posted(page, /gift-card-store\/purchase/);
  await tap(page, 'giftstore.buy.submit');
  const res = await bought;
  expect(res.status(), await res.text()).toBe(201);
  await expect.poll(() => db('state', throwaway.email).wallet).toBeCloseTo(before - 50, 2);
  const code = page.locator('[flt-semantics-identifier$=".code"]').first();
  await expect(code).toBeAttached();
  await expectText(page, /••••/);
  await code.click();
  await expect.poll(() => screenText(page)).not.toMatch(/••••/);
});

test('an unpaid bank-transfer purchase shows no code and no copy button', async ({ page, throwaway }) => {
  await open(page, '/gift-cards', { user: throwaway });
  await tap(page, 'giftstore.amount.50');
  await tap(page, 'giftstore.buy.gateway.bank_transfer');
  const bought = posted(page, /gift-card-store\/purchase/);
  await tap(page, 'giftstore.buy.submit');
  expect((await bought).status()).toBe(201);
  await expect(tids(page, 'giftstore.purchase.').first()).toBeAttached();
  await expectText(page, /Waiting for payment confirmation/);
  await expect(page.locator('[flt-semantics-identifier$=".code"]')).toHaveCount(0);
  await expect(page.locator('[flt-semantics-identifier$=".copy"]')).toHaveCount(0);
});

test('an unpaid card is not presented as "being delivered" with a Resend button', async ({ page, throwaway }) => {
  test.fail(true, 'BUG-014: unpaid card shows the pill "Being delivered" and an enabled "Resend email"');
  await buyUnpaid(throwaway);
  await open(page, '/gift-cards/purchases', { user: throwaway });
  await expectText(page, /Waiting for payment confirmation/);
  expect(await screenText(page)).not.toMatch(/Being delivered|Resend email/);
});

for (const [locale, message] of [['en', /Gift card is not yet available for delivery/], ['ar', /[؀-ۿ]/]]) {
  test(`resend on an unpaid card shows the server refusal (${locale})`, async ({ page, throwaway }) => {
    await buyUnpaid(throwaway);
    await open(page, '/gift-cards/purchases', { user: throwaway, locale });
    const resend = page.locator('[flt-semantics-identifier$=".resend"]').first();
    const refused = posted(page, /gift-card-store\/resend/);
    await resend.click();
    const res = await refused;
    expect(res.status()).toBe(422);
    const serverMessage = (await res.json()).message;
    await expect(tid(page, 'toast')).toBeAttached();
    await expect.poll(() => tid(page, 'toast').innerText()).toContain(serverMessage);
    expect(serverMessage).toMatch(message);
  });
}

test('the unpaid card code is not exposed under Account › Gift cards (backend)', async ({ page, throwaway }) => {
  test.fail(true, 'BUG-006: GET /gift-cards/mine returns the full code before payment; the app lists it');
  const { api } = await buyUnpaid(throwaway);
  const mine = (await api.call('GET', '/gift-cards/mine')).data;
  await open(page, '/account/gift-cards', { user: throwaway });
  await expectText(page, /Gift cards you bought/);
  await page.waitForTimeout(1500);
  expect(mine.filter((c) => c.code), 'codes returned for unpaid purchases').toEqual([]);
});

// Each lockout test owns its card: 5 wrong PINs should lock it for 24 h. The redeem
// route allows 10 requests a minute per customer, so each test uses a throwaway one.
for (const locale of ['en', 'ar']) {
  test(`after 5 wrong PINs the card is locked and the app says why (${locale})`, async ({ page, throwaway }) => {
    test.fail(true, 'BUG-009: the lock never engages (attempt counter rolled back with the DB transaction); the right PIN still redeems');
    const card = db('giftcard');
    const api = client(throwaway);
    for (let i = 0; i < 5; i++) {
      const r = await api.call('POST', '/gift-card-wallet/redeem-gift-card', { code: card.code, pin: '0000' }, { ok: false });
      expect(r.status).toBe(422);
    }
    await open(page, '/account/gift-cards', { user: throwaway, locale });
    await type(page, 'giftcard.code', card.code);
    await type(page, 'giftcard.pin', card.pin); // the right PIN must be refused too
    const answered = posted(page, /redeem-gift-card/);
    await tap(page, 'giftcard.redeem');
    const res = await answered;
    expect(res.status(), 'a locked card must refuse even the right PIN').toBe(422);
    const message = (await res.json()).message;
    expect(message).toMatch(locale === 'ar' ? /[\u0600-\u06FF]/ : /Too many attempts/);
    await expectText(page, new RegExp(message.slice(0, 12)));
  });
}

test('a redeem error is shown in Arabic in the Arabic app', async ({ page, throwaway }) => {
  test.fail(true, 'BUG-013: gift-card redeem errors are hard-coded English on the backend and shown as sent');
  const card = db('giftcard');
  await open(page, '/account/gift-cards', { user: throwaway, locale: 'ar' });
  await type(page, 'giftcard.code', card.code);
  await type(page, 'giftcard.pin', '9999');
  const answered = posted(page, /redeem-gift-card/);
  await tap(page, 'giftcard.redeem');
  expect((await (await answered).json()).message).toMatch(/[\u0600-\u06FF]/);
});

test('redeem throttling (429) is explained in the app', async ({ page, throwaway }) => {
  const api = client(throwaway);
  const card = db('giftcard');
  let status = 0;
  for (let i = 0; i < 12 && status !== 429; i++) status = (await api.call('POST', '/gift-card-wallet/redeem-gift-card', { code: 'ZZZZZZZZZZZZ' + String(1000 + i), pin: '0000' }, { ok: false })).status;
  expect(status).toBe(429);
  await open(page, '/account/gift-cards', { user: throwaway });
  await type(page, 'giftcard.code', card.code);
  await type(page, 'giftcard.pin', card.pin);
  await tap(page, 'giftcard.redeem');
  await expectText(page, /too many|try again|wait/i);
});
