const { test, expect, open, tid, tids, tap, type, expectText, screenText, scrollTo, watchApi, collectErrors, db, client, APP } = require('../support/fixtures');

// ── every hub row opens and loads its data ───────────────────────────────
const HUB = [
  ['account.tile.orders', 'orders.filter.all'], ['account.tile.returns', null], ['account.tile.wishlist', null], ['account.tile.credits', 'wallet.redeem'],
  ['account.profile', 'profile.save'], ['account.addresses', 'account.addresses.add'], ['account.payments', 'payments.method.cod'],
  ['account.wallet', 'wallet.redeem'], ['account.giftcards', 'giftcard.redeem'], ['account.warranties', 'warranties.tab.0'],
  ['account.disputes', null], ['account.tickets', 'tickets.new'], ['account.chats', null], ['account.contracts', null], ['account.bookings', null],
  ['account.myads', 'myads.post'], ['account.qrcode', 'qr.card'], ['account.notifications', 'notifications.settings'],
  ['account.security', 'security.delete'], ['account.language', 'language.ar'], ['account.country', 'country.uae'],
  ['account.help', 'help.contact'], ['account.about', 'page.body'], ['account.policies', 'page.body'],
];

for (const [row, marker] of HUB) {
  test(`hub row ${row} opens, loads without errors and has a way back`, async ({ page, signedIn }) => {
    const calls = watchApi(page);
    await signedIn('/account');
    await expect(tid(page, 'account.profile')).toBeAttached();
    await scrollTo(page, row);
    await tap(page, row);
    if (marker) await expect(tid(page, marker)).toBeAttached();
    await expect(page.getByRole('button', { name: /^(Back|Close)$/ }).first()).toBeAttached();
    await page.waitForTimeout(800);
    await expect(tid(page, 'error.retry')).toHaveCount(0);
    expect(calls.filter((c) => c.status >= 400)).toEqual([]);
    await page.getByRole('button', { name: /^(Back|Close)$/ }).first().click();
    await expect(tid(page, 'account.name').or(tid(page, 'account.language')).or(tid(page, row)).first()).toBeAttached();
  });
}

// ── profile ──────────────────────────────────────────────────────────────
test('profile changes are saved', async ({ page, throwaway }) => {
  await open(page, '/account/profile', { user: throwaway });
  await type(page, 'profile.name', 'QA Renamed');
  await scrollTo(page, 'profile.save');
  const [res] = await Promise.all([page.waitForResponse((r) => /\/profile$/.test(r.url()) && r.request().method() === 'PUT'), tap(page, 'profile.save')]);
  expect(res.status(), await res.text()).toBe(200);
  expect(db('state', throwaway.email).name).toBe('QA Renamed');
});

// ── addresses ────────────────────────────────────────────────────────────
test('addresses: add, make default, delete with confirmation', async ({ page, throwaway }) => {
  test.setTimeout(150_000);
  await open(page, '/account/addresses', { user: throwaway });
  await tap(page, 'account.addresses.add');
  await type(page, 'address.name', 'QA Second');
  await type(page, 'address.phone', '+971508888888');
  await tap(page, 'address.city');
  await page.locator('[flt-semantics-identifier^="address.city."]:not([flt-semantics-identifier^="address.city.sheet"])').first().click();
  await expect(tid(page, 'address.city.sheet')).toHaveCount(0);
  await scrollTo(page, 'address.street');
  await type(page, 'address.area', 'Marina');
  await type(page, 'address.street', 'Second Street 2');
  await tap(page, 'address.save');
  await expect.poll(() => db('state', throwaway.email).addresses).toBe(2);
  const setDefault = page.locator('[flt-semantics-identifier$=".setdefault"]').first();
  await expect(setDefault).toBeAttached();
  const id = (await setDefault.getAttribute('flt-semantics-identifier')).replace('.setdefault', '');
  await setDefault.click();
  await expect(tid(page, `${id}.default`)).toBeAttached();
  await page.locator('[flt-semantics-identifier$=".delete"]').first().click();
  await tap(page, 'account.addresses.delete.confirm');
  await expect.poll(() => db('state', throwaway.email).addresses).toBe(1);
});

// ── wallet and gift cards ────────────────────────────────────────────────
test('redeeming a gift card credits the wallet', async ({ page, throwaway }) => {
  const before = db('state', throwaway.email).wallet;
  const card = db('giftcard');
  await open(page, '/account/wallet', { user: throwaway });
  await tap(page, 'wallet.redeem');
  await type(page, 'giftcard.code', card.code);
  await type(page, 'giftcard.pin', card.pin);
  const [res] = await Promise.all([page.waitForResponse((r) => r.url().includes('redeem-gift-card')), tap(page, 'giftcard.redeem')]);
  expect(res.status(), await res.text()).toBe(200);
  expect(db('state', throwaway.email).wallet).toBeCloseTo(before + 25, 2);
});

test('a wrong PIN shows the error under the code and credits nothing', async ({ page, throwaway }) => {
  const before = db('state', throwaway.email).wallet;
  const card = db('giftcard');
  await open(page, '/account/gift-cards', { user: throwaway });
  await type(page, 'giftcard.code', card.code);
  await type(page, 'giftcard.pin', '9999');
  await tap(page, 'giftcard.redeem');
  await expectText(page, /Invalid code or PIN/);
  expect(db('state', throwaway.email).wallet).toBe(before);
});

test('incomplete gift card input is rejected without a request', async ({ page, signedIn }) => {
  const calls = watchApi(page);
  await signedIn('/account/gift-cards');
  await tap(page, 'giftcard.redeem');
  await page.waitForTimeout(800);
  expect(calls.filter((c) => c.path.includes('redeem-gift-card'))).toHaveLength(0);
  await expectText(page, /16|code/i);
});

// ── notifications ────────────────────────────────────────────────────────
test('a notification can be opened and preferences toggled', async ({ page, throwaway }) => {
  await open(page, '/account/notifications', { user: throwaway });
  await tap(page, 'notifications.settings');
  const [res] = await Promise.all([page.waitForResponse((r) => r.url().includes('preferences') && r.request().method() === 'PUT'), tap(page, 'prefs.sms')]);
  expect(res.status()).toBe(200);
  await page.getByRole('button', { name: 'Back' }).click();
  await tids(page, 'notifications.item.').first().click();
  await expect(tid(page, 'wallet.redeem')).toBeAttached();
});

// ── support, help, QR ────────────────────────────────────────────────────
test('ticket creation failure (backend G43) is explained and keeps the input', async ({ page, signedIn }) => {
  await signedIn('/account/tickets/new');
  await tap(page, 'ticket.category.account');
  await type(page, 'ticket.subject', 'QA e2e subject');
  await type(page, 'ticket.message', 'QA e2e message body, long enough to pass.');
  await tap(page, 'ticket.submit');
  await expect(tid(page, 'ticket.error')).toBeAttached();
  expect(await screenText(page)).not.toMatch(/SQLSTATE|Exception|Field 'id'/);
  await expect(page.locator('input').or(tid(page, 'ticket.subject')).first()).toBeAttached();
});

test('help center expands a category and never shows the reference brand', async ({ page, signedIn }) => {
  await signedIn('/help');
  await tids(page, 'help.category.').first().click();
  await expect(tids(page, 'help.article.').first()).toBeAttached();
  expect(await screenText(page)).not.toMatch(/noon|نون/i);
  await tids(page, 'help.article.').first().click();
  await expect(tid(page, 'help.article.body')).toBeAttached();
  expect(await screenText(page)).not.toMatch(/noon|نون/i);
});

for (const route of ['/help', '/pages/privacy-policy']) {
  test(`deep-linked ${route} offers a way back into the app`, async ({ page, signedIn }) => {
    test.fail(true, 'BUG-011: full-screen pages opened by link have no back/home control');
    await signedIn(route);
    await expectText(page, /Help center|Privacy Policy/);
    await expect(page.getByRole('button', { name: /^(Back|Close)$/ }).first()).toBeAttached({ timeout: 4000 });
  });
}

test('the QR code can be copied and regenerated', async ({ page, context, throwaway }) => {
  await context.grantPermissions(['clipboard-read', 'clipboard-write']);
  await open(page, '/account/qr-code', { user: throwaway });
  await tap(page, 'qr.copy');
  await expect.poll(() => page.evaluate(() => navigator.clipboard.readText())).toContain(throwaway.id ? '/r/' : '');
  const [res] = await Promise.all([page.waitForResponse((r) => r.url().includes('regenerate')), tap(page, 'qr.regenerate')]);
  expect(res.status()).toBe(200);
});

// ── security (throwaway accounts only) ───────────────────────────────────
test('changing the password signs out and the form requires a match', async ({ page, throwaway }) => {
  await open(page, '/account/security', { user: throwaway });
  await tap(page, 'security.password');
  await type(page, 'security.current', throwaway.password);
  await type(page, 'security.new', 'Changed@12345');
  await type(page, 'security.confirm', 'Mismatch@12345');
  const calls = watchApi(page);
  await tap(page, 'security.password.save');
  await page.waitForTimeout(800);
  expect(calls.filter((c) => c.path.includes('change-password'))).toHaveLength(0);
  await type(page, 'security.confirm', 'Changed@12345');
  const [res] = await Promise.all([page.waitForResponse((r) => r.url().includes('change-password') && r.request().method() === 'POST'), tap(page, 'security.password.save')]);
  expect(res.status(), await res.text()).toBe(200);
  await expect(tid(page, 'login.submit').or(tid(page, 'account.login')).first()).toBeAttached();
});

test('log out of all devices drops to guest', async ({ page, throwaway }) => {
  await open(page, '/account/security', { user: throwaway });
  await tap(page, 'security.logoutall');
  await tap(page, 'security.logoutall.confirm');
  await expect(tid(page, 'login.submit').or(tid(page, 'account.login')).first()).toBeAttached();
});

test('delete account needs the typed word, then closes the account', async ({ page, throwaway }) => {
  await open(page, '/account/security', { user: throwaway });
  await tap(page, 'security.delete');
  const calls = watchApi(page);
  await tap(page, 'security.delete.confirm', { force: true });
  await page.waitForTimeout(800);
  expect(calls.filter((c) => c.method === 'DELETE')).toHaveLength(0);
  await type(page, 'security.delete.input', 'DELETE');
  await tap(page, 'security.delete.confirm');
  await expect(tid(page, 'account.login').or(tid(page, 'login.submit')).first()).toBeAttached();
  await expect.poll(() => db('state', throwaway.email).status).toBe('deleted');
});
