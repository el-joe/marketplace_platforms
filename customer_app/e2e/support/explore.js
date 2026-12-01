// Dev helper: node support/explore.js <route> <out.png> [worker|guest] [locale] [width] [height] [steps.js]
const { chromium } = require('@playwright/test');
const app = require('./app');
const fs = require('fs');
(async () => {
  const [route = '/home', out = '/tmp/x.png', who = 'guest', locale = 'en', w = '390', h = '844', steps] = process.argv.slice(2);
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: +w, height: +h }, locale: 'en-US' });
  await app.hermetic(context);
  const page = await context.newPage();
  const errors = app.collectErrors(page);
  const calls = app.watchApi(page);
  const user = who === 'guest' ? null : app.db('seed', who);
  await app.open(page, route, { user, locale });
  await page.waitForTimeout(3500);
  if (steps) await require(require('path').resolve(steps))(page, app, user);
  await page.screenshot({ path: out });
  const ids = await page.evaluate(() => [...document.querySelectorAll('[flt-semantics-identifier]')].map((e) => e.getAttribute('flt-semantics-identifier')));
  console.log('URL', page.url());
  console.log('IDS', ids.join(' '));
  console.log('TEXT', (await app.screenText(page)).replace(/\n/g, ' | ').slice(0, 2500));
  console.log('API', calls.map((c) => `${c.method} ${c.path} ${c.status}`).join('; '));
  if (errors.length) console.log('ERRORS', errors.slice(0, 8));
  await browser.close();
})();
