const { test, expect, open, seed, tid, tap, expectText, screenText, APP } = require('../support/fixtures');

const firstRun = { locale: null, site: null };

test.describe('first run, country and language', () => {
  test('a fresh install shows the country and language picker, then home', async ({ page }) => {
    await open(page, '/home', firstRun);
    await expect(tid(page, 'welcome.continue')).toBeVisible();
    for (const c of ['uae', 'ksa', 'egy', 'kwt']) await expect(tid(page, `country.${c}`)).toBeAttached();
    await tap(page, 'country.uae');
    await tap(page, 'welcome.continue');
    await expect(tid(page, 'home.search')).toBeAttached();
    await expectText(page, /Deliver to UAE/);
  });

  test('the first-run picker keeps the originally requested route', async ({ page }) => {
    await open(page, '/categories', firstRun);
    await tap(page, 'welcome.continue');
    await expect(tid(page, 'category.electronics')).toBeAttached();
  });

  test('choosing Arabic on first run switches the whole app to RTL and persists', async ({ page }) => {
    await open(page, '/home', firstRun);
    await tap(page, 'welcome.language.1');
    await expectText(page, /أهلاً بك في ناوي/);
    await tap(page, 'welcome.continue');
    await expectText(page, /الرئيسية/);
    const home = await tid(page, 'tab.home').boundingBox();
    const cart = await tid(page, 'tab.cart').boundingBox();
    expect(home.x, 'tab bar is mirrored').toBeGreaterThan(cart.x);
    await page.reload();
    await expectText(page, /الرئيسية/);
    await expect(tid(page, 'welcome.continue')).toHaveCount(0);
  });

  test('choosing another country changes the store and the currency', async ({ page }) => {
    const sites = [];
    page.on('request', (r) => { const m = r.url().match(/\/api\/customer\/v1\/(uae|ksa|egy|kwt|omn)\//); if (m) sites.push(m[1]); });
    await open(page, '/home', firstRun);
    await tap(page, 'country.ksa');
    sites.length = 0;
    await tap(page, 'welcome.continue');
    await expect(tid(page, 'home.deliver')).toBeAttached();
    await expect.poll(() => sites).toContain('ksa');
    await expectText(page, /Deliver to KSA/);
  });

  test('country can be changed later from Account and survives a reload', async ({ page }) => {
    await open(page, '/account');
    await tap(page, 'account.country');
    await tap(page, 'country.egy');
    await tap(page, 'welcome.continue');
    await expect.poll(() => page.evaluate(() => localStorage.getItem('flutter.nawy.site_code'))).toBe('"egy"');
    await page.goto(`${APP}/#/home`);
    await page.reload();
    await expectText(page, /Deliver to Egypt/);
  });

  test('language can be switched from Account and back', async ({ page }) => {
    await open(page, '/account/language');
    await tap(page, 'language.ar');
    await expectText(page, /اللغة/);
    await tap(page, 'language.en');
    await expectText(page, /Language/);
  });

  test('guest account offers the language switch', async ({ page }) => {
    await open(page, '/account');
    await tap(page, 'account.language.1');
    await expectText(page, /حسابي/);
  });
});
