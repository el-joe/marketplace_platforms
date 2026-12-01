const { test, expect, open, tid, tids, tap, type, expectText, screenText, scrollTo, watchApi, collectErrors, db, client, APP } = require('../support/fixtures');

const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAQAAAADCAYAAAC09K7GAAAAEklEQVR42mNkYPhfz4AEmBgIAwBDSgIDq3tTYQAAAABJRU5ErkJggg==', 'base64');
const posted = (page, re, method = 'POST') => page.waitForResponse((r) => re.test(r.url()) && r.request().method() === method);
const TRAVEL = '/travel/qa-istanbul-city-break-isdxio';

// ── classifieds ──────────────────────────────────────────────────────────
test.describe('classifieds', () => {
  test('home shows sections and rails; a section opens its list', async ({ page, guest }) => {
    await guest('/classifieds');
    await expect(tid(page, 'classifieds.section.qa-property')).toBeAttached();
    await tap(page, 'classifieds.section.qa-property');
    await expect(tid(page, 'classifieds.ad.CL-QAP80001')).toBeAttached();
  });

  test('rent / sale filters narrow the list and clearing restores it', async ({ page, guest }) => {
    await guest('/classifieds/section/qa-property');
    await expect(tid(page, 'classifieds.ad.CL-QAP80003')).toBeAttached();
    await tap(page, 'classifieds.filter.rent');
    await expect(tid(page, 'classifieds.ad.CL-QAP80003')).toHaveCount(0);
    await expect(tid(page, 'classifieds.ad.CL-QAP80001')).toBeAttached();
    await tap(page, 'classifieds.filter.rent');
    await expect(tid(page, 'classifieds.ad.CL-QAP80003')).toBeAttached();
  });

  test('a price range with no ads shows an empty state that can be cleared', async ({ page, guest }) => {
    await guest('/classifieds/section/qa-property');
    await tap(page, 'classifieds.filter.price');
    await type(page, 'classifieds.price.min', '99999999');
    await tap(page, 'classifieds.price.apply');
    await expect(tid(page, 'classifieds.empty.clear')).toBeAttached();
    await tap(page, 'classifieds.empty.clear');
    await expect(tid(page, 'classifieds.ad.CL-QAP80001')).toBeAttached();
  });

  test('map is a coming-soon list of located ads', async ({ page, guest }) => {
    await guest('/classifieds/map');
    await expect(tid(page, 'classifieds.map.soon')).toBeAttached();
    await tap(page, 'classifieds.pin.CL-QAP80001');
    await expect(tid(page, 'classifieds.ad.inquire')).toBeAttached();
  });

  test('a guest asking about an ad is sent to login', async ({ page, guest }) => {
    await guest('/classifieds/ad/CL-QAP80002');
    await tap(page, 'classifieds.ad.inquire');
    await expect(tid(page, 'login.submit')).toBeAttached();
  });

  test('seller chat says it is coming soon', async ({ page, guest }) => {
    await guest('/classifieds/ad/CL-QAP80002');
    await tap(page, 'classifieds.ad.chat');
    await expectText(page, /coming soon/i);
  });

  test('buyer signs the contract once, then sends an inquiry', async ({ page, throwaway }) => {
    await open(page, '/classifieds/ad/CL-QAP80002', { user: throwaway });
    await tap(page, 'classifieds.ad.inquire');
    await expect(tid(page, 'classifieds.contract.content')).toBeAttached();
    await type(page, 'classifieds.contract.name', 'QA Buyer');
    await tap(page, 'classifieds.contract.accept');
    const signed = posted(page, /contract/);
    await tap(page, 'classifieds.contract.sign');
    expect((await signed).status()).toBeLessThan(300);
    // The inquiry sheet follows the signature directly.
    if (await tid(page, 'classifieds.contract.continue').count()) await tap(page, 'classifieds.contract.continue');
    await expect(tid(page, 'classifieds.inquiry.sheet')).toBeAttached();
    await type(page, 'classifieds.inquiry.message', 'QA: is it still available?');
    const sent = posted(page, /inquir/);
    await tap(page, 'classifieds.inquiry.send');
    expect((await sent).status()).toBeLessThan(300);
    await page.goto(`${APP}/#/account/inquiries`);
    await page.reload();
    await expect(tids(page, 'inquiries.item.').first()).toBeAttached();
  });

  test('post an ad with a photo; once rejected it can be edited and deleted', async ({ page, throwaway }) => {
    test.setTimeout(150_000);
    await open(page, '/account/my-ads', { user: throwaway });
    const loaded = Promise.all([page.waitForResponse(/classified\/sections\?placement=nav/), page.waitForResponse(/\/cities/)]);
    await tap(page, 'myads.post');
    await loaded;
    await page.waitForTimeout(500);
    await tap(page, 'adform.section');
    await page.locator('[flt-semantics-identifier^="adform.section."]:not([flt-semantics-identifier^="adform.section.sheet"])').first().click();
    await type(page, 'adform.title.en', 'QA e2e bicycle');
    await type(page, 'adform.title.ar', 'دراجة اختبار');
    await scrollTo(page, 'adform.price');
    await type(page, 'adform.price', '150');
    await scrollTo(page, 'adform.city');
    await tap(page, 'adform.city');
    await page.locator('[flt-semantics-identifier^="adform.city."]:not([flt-semantics-identifier^="adform.city.sheet"])').first().click();
    await scrollTo(page, 'adform.desc.en');
    await type(page, 'adform.desc.en', 'QA e2e description of a bicycle in good condition.');
    await scrollTo(page, 'adform.desc.ar');
    await type(page, 'adform.desc.ar', 'وصف دراجة اختبار بحالة جيدة');
    await scrollTo(page, 'adform.photos');
    const [chooser] = await Promise.all([page.waitForEvent('filechooser'), tap(page, 'adform.photos')]);
    await chooser.setFiles({ name: 'bike.png', mimeType: 'image/png', buffer: PNG });
    await page.waitForTimeout(800);
    const created = posted(page, /\/classified/);
    await tap(page, 'adform.submit');
    const res = await created;
    expect(res.status(), await res.text()).toBeLessThan(300);
    await page.goto(`${APP}/#/account/my-ads`);
    await page.reload();
    await tids(page, 'myads.item.').first().click();
    await expect(tid(page, 'myad.header')).toBeAttached();
    await expectText(page, /QA e2e bicycle/);
    await expectText(page, /In review/);
    await expect(tid(page, 'myad.delete')).toHaveCount(0); // server rule: not while in review
    const { number } = db('rejectad', throwaway.email);
    await page.goto(`${APP}/#/account/my-ads/${number}`);
    await page.reload();
    await expectText(page, /QA e2e: please add details/);
    await tap(page, 'myad.edit');
    await type(page, 'adform.title.en', 'QA e2e bicycle (updated)');
    const saved = page.waitForResponse((r) => /classified-listings/.test(r.url()) && ['POST', 'PUT', 'PATCH'].includes(r.request().method()));
    await tap(page, 'adform.submit');
    expect((await saved).status()).toBeLessThan(300);
    await page.goto(`${APP}/#/account/my-ads/${number}`);
    await page.reload();
    await expectText(page, /bicycle \(updated\)/);
    await tap(page, 'myad.delete');
    const removed = posted(page, /\/classified/, 'DELETE');
    await tap(page, 'myad.delete.confirm');
    expect((await removed).status()).toBeLessThan(300);
    await expect(tid(page, 'myads.empty')).toBeAttached();
  });

  test('opening the section picker before the sections arrive does not leave it empty', async ({ page, signedIn }) => {
    test.fail(true, 'BUG-016: the picker sheet opens empty (no spinner, never fills) when sections are still loading');
    await page.context().route(/classified\/sections/, async (r) => { await new Promise((s) => setTimeout(s, 3000)); await r.continue(); });
    await signedIn('/account/my-ads/new');
    await tap(page, 'adform.section');
    await expect(page.locator('[flt-semantics-identifier^="adform.section."]:not([flt-semantics-identifier^="adform.section.sheet"])').first()).toBeAttached({ timeout: 10_000 });
  });

  test('an empty ad form is rejected without a request', async ({ page, signedIn }) => {
    const calls = watchApi(page);
    await signedIn('/account/my-ads/new');
    await tap(page, 'adform.submit');
    await page.waitForTimeout(1000);
    expect(calls.filter((c) => c.method === 'POST')).toHaveLength(0);
    await expectText(page, /required|choose|enter/i);
  });
});

// ── travel ───────────────────────────────────────────────────────────────
test.describe('travel', () => {
  test('list, category chip and on-device search', async ({ page, guest }) => {
    await guest('/travel');
    await expect(tid(page, 'travel.package.qa-istanbul-city-break-isdxio')).toBeAttached();
    await tap(page, 'travel.cat.city-breaks');
    await expect(tid(page, 'travel.package.qa-maldives-overwater-escape-2xpncb')).toHaveCount(0);
    await tap(page, 'travel.cat.all');
    await type(page, 'travel.search', 'maldives');
    await expect(tid(page, 'travel.package.qa-istanbul-city-break-isdxio')).toHaveCount(0);
    await expect(tid(page, 'travel.package.qa-maldives-overwater-escape-2xpncb')).toBeAttached();
  });

  test('the total follows the number of travellers', async ({ page, guest }) => {
    await guest(TRAVEL);
    await expectText(page, /1 traveller|2 travellers/);
    const before = await screenText(page);
    await tap(page, 'travel.travellers.inc');
    await expect.poll(() => screenText(page)).not.toBe(before);
    await expectText(page, /AED (4,300|6,450)/);
  });

  test('an inquiry validates, then is sent', async ({ page, signedIn }) => {
    await signedIn(TRAVEL);
    await tap(page, 'travel.inquire');
    const calls = watchApi(page);
    await tap(page, 'travel.inquiry.send');
    await page.waitForTimeout(800);
    expect(calls.filter((c) => c.method === 'POST')).toHaveLength(0);
    await type(page, 'travel.inquiry.phone', '+971501234567');
    await type(page, 'travel.inquiry.message', 'QA e2e: are meals included?');
    const sent = posted(page, /inquir/);
    await tap(page, 'travel.inquiry.send');
    const res = await sent;
    expect(res.status(), await res.text()).toBeLessThan(300);
  });

  test('booking is created, listed under Bookings, takes a passport and can be opened', async ({ page, throwaway }) => {
    await open(page, TRAVEL, { user: throwaway });
    await tap(page, 'travel.book');
    await expect(tid(page, 'travel.book.confirm')).toBeAttached();
    const booked = posted(page, /\/bookings$/);
    await tap(page, 'travel.book.confirm');
    expect((await booked).status()).toBe(201);
    await expect(tid(page, 'travel.book.done')).toBeAttached();
    await tap(page, 'travel.book.bookings');
    await tids(page, 'bookings.item.').first().click();
    await expect(tid(page, 'booking.header')).toBeAttached();
    await scrollTo(page, 'booking.passport');
    const [chooser] = await Promise.all([page.waitForEvent('filechooser'), tap(page, 'booking.passport')]);
    const uploaded = posted(page, /passport|documents/);
    await chooser.setFiles({ name: 'passport.png', mimeType: 'image/png', buffer: PNG });
    const res = await uploaded;
    expect(res.status(), await res.text()).toBeLessThan(300);
  });

  test('an unknown package shows an error with a way back', async ({ page, guest }) => {
    test.fail(true, 'BUG-012: vertical detail error states have no back control');
    await guest('/travel/nope');
    await expect(tid(page, 'error.retry')).toBeAttached();
    await expect(page.getByRole('button', { name: /^(Back|Close)$/ })).toBeAttached({ timeout: 4000 });
  });
});

// TO BE REMOVED IN P10 (PLAN §13, G50): the typed travel signature without terms
// is going away. Isolated here so it can be deleted in one piece.
test.describe('travel signature (to be removed in P10)', () => {
  test('a booking can currently be signed by typing a name', async ({ page, throwaway }) => {
    await open(page, TRAVEL, { user: throwaway });
    await tap(page, 'travel.book');
    await tap(page, 'travel.book.confirm');
    await expect(tid(page, 'travel.contract')).toBeAttached();
    await type(page, 'travel.contract.signature', 'QA Traveller');
    const signed = posted(page, /\/contract$/);
    await tap(page, 'travel.contract.sign');
    expect((await signed).status()).toBeLessThan(300);
  });
});

// ── marketers ────────────────────────────────────────────────────────────
test.describe('marketers', () => {
  test('directory opens a profile; booking an ad says coming soon', async ({ page, guest }) => {
    await guest('/marketers');
    await tids(page, 'marketers.item.').first().click();
    await expect(tid(page, 'marketer.name')).toBeAttached();
    await tap(page, 'marketer.bookad');
    await expectText(page, /coming soon/i);
    await tap(page, 'marketer.back');
    await expect(tid(page, 'marketers.type.all')).toBeAttached();
  });

  test('a guest tapping Chat is asked to log in', async ({ page, guest }) => {
    await guest('/marketers/omar-the-tech-guy-profile');
    await tap(page, 'marketer.chat');
    await expect(tid(page, 'login.submit')).toBeAttached();
  });

  test('chat with a marketer sends a message and lists the conversation', async ({ page, throwaway }) => {
    await open(page, '/marketers/omar-the-tech-guy-profile', { user: throwaway });
    await tap(page, 'marketer.chat');
    await expect(tid(page, 'chat.input')).toBeAttached();
    await type(page, 'chat.input', 'QA e2e hello');
    const sent = posted(page, /\/messages$/);
    await tap(page, 'chat.send');
    expect((await sent).status()).toBeLessThan(300);
    await expectText(page, /QA e2e hello/);
    await page.goto(`${APP}/#/account/chats`);
    await page.reload();
    await expect(tids(page, 'chats.item.').first()).toBeAttached();
  });
});

// ── live ─────────────────────────────────────────────────────────────────
test.describe('live', () => {
  const REPLAY = '01a21e05-f36b-73f4-81d8-8d59d3d2b758';
  const SCHEDULED = '01a21e05-f36e-71c5-a48c-e50405b2cdc6';
  const ENDED = '01a21e05-f371-7328-802b-9420b7cb2e80';

  test('lists live, upcoming and replays', async ({ page, guest }) => {
    await guest('/live');
    await expectText(page, /Live now/);
    await expectText(page, /Upcoming & replays/);
  });

  test('an MP4 replay opens the player and loads the media', async ({ page, guest }) => {
    const media = [];
    page.on('request', (r) => /\.(mp4|m3u8)/.test(r.url()) && media.push(r.url()));
    await guest('/live');
    await tap(page, `live.stream.${REPLAY}`);
    await expect(tid(page, 'live.player.close')).toBeAttached();
    await expect.poll(() => media.length).toBeGreaterThan(0);
    await tap(page, 'live.player.close');
    await expect(tid(page, `live.stream.${REPLAY}`)).toBeAttached();
  });

  for (const [name, id] of [['scheduled', SCHEDULED], ['ended without replay', ENDED]]) {
    test(`a ${name} stream shows a fallback`, async ({ page, guest }) => {
      await guest(`/live/${id}`);
      await expect(tid(page, 'live.player.fallback')).toBeAttached();
      await expect(tid(page, 'live.player.close')).toBeAttached();
    });
  }
});

// ── deals ────────────────────────────────────────────────────────────────
test.describe('deals', () => {
  test('shows discounted and popular rails, and category chips filter them', async ({ page, guest }) => {
    await guest('/deals');
    await expectText(page, /Biggest discounts/);
    await tap(page, 'deals.cat.electronics');
    await expect(tid(page, 'product.be8f1519-58d1-4d31-8e98-9bcec8db0fe7')).toHaveCount(0);
    await expect(tid(page, 'product.84815e43-7f1f-41ea-b8d9-57c2c2905f83')).toBeAttached();
    await tap(page, 'deals.cat.all');
    await expect(tid(page, 'product.84815e43-7f1f-41ea-b8d9-57c2c2905f83')).toBeAttached();
  });

  test('a category chip that is offered has products', async ({ page, guest }) => {
    test.fail(true, 'BUG-015: "Automotive" counts 1 product in /categories/browse but /products?category=automotive is empty (backend)');
    await guest('/deals');
    await tap(page, 'deals.cat.automotive');
    await expect(tid(page, 'product.be8f1519-58d1-4d31-8e98-9bcec8db0fe7')).toBeAttached({ timeout: 8000 });
  });

  test('the search entry opens search', async ({ page, guest }) => {
    await guest('/deals');
    await tap(page, 'deals.search');
    await expect(tid(page, 'search.input')).toBeAttached();
  });
});
