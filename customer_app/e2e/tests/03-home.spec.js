const fs = require('fs');
const path = require('path');
const { test, expect, open, tid, tids, tap, expectText, scrollTo, APP } = require('../support/fixtures');

const fixture = fs.readFileSync(path.resolve(__dirname, '../../test/fixtures/home_uae.json'), 'utf8');
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAQAAAADCAYAAAC09K7GAAAAEklEQVR42mNkYPhfz4AEmBgIAwBDSgIDq3tTYQAAAABJRU5ErkJggg==', 'base64');

/** Serve the saved real `uae` page-builder response with local placeholder images. */
async function mockHome(page) {
  await page.context().route(/\/api\/customer\/v1\/uae\/home(\?|$)/, (r) =>
    r.fulfill({
      status: 200,
      contentType: 'application/json',
      headers: { 'access-control-allow-origin': '*' },
      body: fixture.replace(/https:\/\/[a-z.]*nawyweb\.com\/storage\//g, 'http://localhost:5173/__img/').replace(/https:\\\/\\\/[a-z.]*nawyweb\.com\\\/storage\\\//g, 'http:\\/\\/localhost:5173\\/__img\\/'),
    }));
  await page.context().route('**/__img/**', (r) => r.fulfill({ status: 200, contentType: 'image/png', body: PNG }));
}

test.describe('home', () => {
  test('a store with no sections shows the fallback with working actions', async ({ page }) => {
    await open(page, '/home');
    await expect(tid(page, 'home.fallback')).toBeAttached();
    await tap(page, 'home.explore');
    await expect(tid(page, 'category.electronics')).toBeAttached();
  });

  test('page-builder blocks from a real uae response render', async ({ page }) => {
    await mockHome(page);
    await open(page, '/home');
    await expect(tids(page, 'home.section.').first()).toBeAttached();
    const seen = new Set();
    for (let i = 0; i < 30; i++) {
      for (const id of await tids(page, 'home.block.').evaluateAll((els) => els.map((e) => e.getAttribute('flt-semantics-identifier')))) seen.add(id);
      await page.mouse.move(195, 500);
      await page.mouse.wheel(0, 600);
      await page.waitForTimeout(250);
    }
    expect(seen.size, [...seen].join(' ')).toBeGreaterThanOrEqual(3);
    await expect(tid(page, 'home.top')).toBeAttached();
    await tap(page, 'home.top');
  });

  test('the reference brand never appears on the home page', async ({ page }) => {
    await mockHome(page);
    await open(page, '/home');
    await expect(tids(page, 'home.section.').first()).toBeAttached();
    const { screenText } = require('../support/fixtures');
    for (let i = 0; i < 20; i++) {
      expect(await screenText(page)).not.toMatch(/noon|نون/i);
      await page.mouse.move(195, 500);
      await page.mouse.wheel(0, 700);
      await page.waitForTimeout(200);
    }
  });

  test('a failing home request shows an error with a working Retry', async ({ page }) => {
    let fail = true;
    await page.context().route(/\/uae\/home(\?|$)/, (r) =>
      fail ? r.fulfill({ status: 500, contentType: 'application/json', headers: { 'access-control-allow-origin': '*' }, body: '{"message":"SQLSTATE secret"}' }) : r.continue());
    await open(page, '/home');
    await expect(tid(page, 'error.retry')).toBeAttached();
    const { screenText } = require('../support/fixtures');
    expect(await screenText(page)).not.toContain('SQLSTATE');
    fail = false;
    await tap(page, 'error.retry');
    await expect(tid(page, 'home.fallback')).toBeAttached();
  });

  test('a network failure shows the offline state', async ({ page }) => {
    await page.context().route(/\/uae\/home(\?|$)/, (r) => r.abort('internetdisconnected'));
    await open(page, '/home');
    await expect(tid(page, 'error.retry')).toBeAttached();
    await expectText(page, /offline|connection|internet/i);
  });

  for (const [service, marker] of [['classifieds', 'classifieds.search'], ['travel', 'travel.search'], ['marketers', 'marketers.search'], ['live', 'live.search']]) {
    test(`service tile ${service} opens its vertical and back returns home`, async ({ page }) => {
      await open(page, '/home');
      await tap(page, `home.service.${service}`);
      await expect(tid(page, marker)).toBeAttached();
      await tap(page, 'search.back');
      await expect(tid(page, 'home.search')).toBeAttached();
    });
  }

  test('the header search opens search and back returns home', async ({ page }) => {
    await open(page, '/home');
    await tap(page, 'home.search');
    await expect(tid(page, 'search.input')).toBeAttached();
    await tap(page, 'search.back');
    await expect(tid(page, 'home.search')).toBeAttached();
  });

  test('deliver-to opens the country picker', async ({ page }) => {
    await open(page, '/home');
    await tap(page, 'home.deliver');
    await expect(tid(page, 'country.uae')).toBeAttached();
  });

  test('the tab bar reaches all five tabs', async ({ page }) => {
    await open(page, '/home');
    for (const [tab, marker] of [['categories', 'categories.search'], ['deals', 'deals.search'], ['account', 'account.login'], ['cart', 'cart.empty'], ['home', 'home.search']]) {
      await tap(page, `tab.${tab}`);
      await expect(tid(page, marker)).toBeAttached();
    }
  });
});
