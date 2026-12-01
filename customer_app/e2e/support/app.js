// Shared helpers: boot the Flutter web app with a seeded state and drive it by test ids.
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');
const { expect } = require('@playwright/test');

const APP = process.env.APP_URL || 'http://localhost:5173';
const API = process.env.API_URL || 'http://localhost:8090';
const WEB_BUILD = path.resolve(__dirname, '../../build/web_local');
const PROD_HOSTS = /(^|\.)nawyweb\.com$/;

const UAE = () => countries().find((c) => c.site_code === 'uae');
let _countries;
function countries() {
  if (!_countries) {
    const out = execFileSync('curl', ['-sf', '-H', 'X-Locale: en', `${API}/api/customer/v1/countries`]);
    _countries = JSON.parse(out).data;
  }
  return _countries;
}

function db(...args) {
  const out = execFileSync('php', [path.join(__dirname, 'local-db.php'), ...args], { encoding: 'utf8' });
  return JSON.parse(out);
}

/** Keep every context off production and serve CanvasKit from the local build. */
async function hermetic(context) {
  await context.route(/^https?:\/\/([a-z0-9-]+\.)*nawyweb\.com\//, (r) => {
    context.__prodRequests = (context.__prodRequests || []).concat(r.request().url());
    return r.abort();
  });
  await context.route('https://www.gstatic.com/flutter-canvaskit/**', async (route) => {
    const rel = new URL(route.request().url()).pathname.split('/').slice(3).join('/');
    const file = path.join(WEB_BUILD, 'canvaskit', rel);
    if (!fs.existsSync(file)) return route.continue();
    return route.fulfill({
      path: file,
      headers: { 'access-control-allow-origin': '*' },
      contentType: file.endsWith('.wasm') ? 'application/wasm' : 'text/javascript',
    });
  });
}

/**
 * Writes shared_preferences + flutter_secure_storage values into localStorage,
 * so a test starts past the first-run picker and (optionally) signed in without
 * spending the 10/min login throttle.
 */
async function seed(page, { locale = 'en', site = 'uae', user = null, guestCart = null } = {}) {
  await page.goto(`${APP}/favicon.png`);
  const country = countries().find((c) => c.site_code === site);
  await page.evaluate(async ({ locale, site, country, user, guestCart }) => {
    localStorage.clear();
    if (locale) localStorage.setItem('flutter.nawy.locale', JSON.stringify(locale));
    if (site) {
      localStorage.setItem('flutter.nawy.site_code', JSON.stringify(site));
      localStorage.setItem('flutter.nawy.country_json', JSON.stringify(JSON.stringify(country)));
    }
    const secrets = {};
    if (user) {
      secrets['nawy.access_token'] = user.accessToken;
      secrets['nawy.refresh_token'] = user.refreshToken;
    }
    if (guestCart) secrets[`nawy.guest_cart_token.${site}`] = guestCart;
    if (!Object.keys(secrets).length) return;
    const b64 = (u8) => btoa(String.fromCharCode(...new Uint8Array(u8)));
    const key = await crypto.subtle.generateKey({ name: 'AES-GCM', length: 256 }, true, ['encrypt', 'decrypt']);
    localStorage.setItem('FlutterSecureStorage', b64(await crypto.subtle.exportKey('raw', key)));
    for (const [k, v] of Object.entries(secrets)) {
      const iv = crypto.getRandomValues(new Uint8Array(12));
      const ct = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, key, new TextEncoder().encode(v));
      localStorage.setItem(`FlutterSecureStorage.${k}`, `${b64(iv)}.${b64(ct)}`);
    }
  }, { locale, site, country, user, guestCart });
}

/** A node by test id. */
const tid = (page, id) => page.locator(`[flt-semantics-identifier="${id}"]`);
/** All nodes whose id starts with a prefix. */
const tids = (page, prefix) => page.locator(`[flt-semantics-identifier^="${prefix}"]`);

/** Seed (unless seedOpts === false) and open an app route (hash URL). */
async function open(page, route = '/home', seedOpts = {}) {
  if (seedOpts !== false) await seed(page, seedOpts);
  await page.goto(`${APP}/#${route}`);
  await page.locator('flt-semantics-host flt-semantics').first().waitFor({ state: 'attached', timeout: 45_000 });
}

/** Visible text of the semantics tree (labels + values). */
function screenText(page) {
  return page.evaluate(() => {
    const host = document.querySelector('flt-semantics-host');
    if (!host) return '';
    const out = [];
    for (const el of host.querySelectorAll('*')) {
      const label = el.getAttribute('aria-label');
      if (label) out.push(label);
      for (const n of el.childNodes) if (n.nodeType === 3 && n.textContent.trim()) out.push(n.textContent.trim());
      if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') out.push(el.value);
    }
    return out.join('\n');
  });
}

async function expectText(page, re, timeout = 20_000) {
  await expect.poll(() => screenText(page), { timeout, message: `text ${re}` }).toMatch(re);
}

async function expectNoText(page, re) {
  expect(await screenText(page)).not.toMatch(re);
}

/** Scroll the screen down until the node exists inside the viewport. */
async function scrollTo(page, id, { max = 25, step = 350, up = false } = {}) {
  const node = tid(page, id).first();
  const vp = page.viewportSize();
  for (let i = 0; i < max; i++) {
    const box = (await node.count()) ? await node.boundingBox() : null;
    if (box && box.y >= 40 && box.y + Math.min(box.height, 60) <= vp.height - 90) return node;
    let dir = up ? -1 : 1;
    if (box) dir = box.y < 40 ? -1 : 1;
    await page.mouse.move(vp.width / 2, vp.height / 2);
    await page.mouse.wheel(0, dir * step);
    await page.waitForTimeout(250);
  }
  await expect(node, `scrollTo ${id}`).toBeAttached({ timeout: 1000 });
  return node;
}

async function tap(page, id, opts = {}) {
  const node = tid(page, id).first();
  await node.waitFor({ state: 'attached', timeout: opts.timeout || 20_000 });
  await node.click({ timeout: 10_000, ...opts });
}

/**
 * Type into a Flutter text field. The DOM <input> exists only while the field is
 * focused, and the field itself is usually the lower part of the id's node.
 * Typing is verified (a route transition can steal focus) and retried.
 */
async function type(page, id, text) {
  const node = tid(page, id).first();
  await node.waitFor({ state: 'attached', timeout: 20_000 });
  let value = '';
  for (let attempt = 0; attempt < 3; attempt++) {
    const input = node.locator('input, textarea').first();
    const box = (await input.count()) ? await input.boundingBox() : await node.boundingBox();
    await page.mouse.click(box.x + box.width / 2, box.y + box.height - Math.min(box.height / 2, 22));
    await page.waitForTimeout(300 + attempt * 500);
    if (await page.evaluate(() => !!document.activeElement?.value)) await page.keyboard.press('Control+A');
    await page.keyboard.type(text, { delay: 15 });
    await page.waitForTimeout(200);
    value = await page.evaluate(() => {
      let el = document.activeElement;
      while (el && el.shadowRoot && el.shadowRoot.activeElement) el = el.shadowRoot.activeElement;
      return el && 'value' in el ? el.value : '';
    });
    // Fields with input formatters may group or filter what was typed.
    if (value.replace(/[\s-]/g, '').toLowerCase() === text.replace(/[\s-]/g, '').toLowerCase()) return;
  }
  throw new Error(`type(${id}): field holds ${JSON.stringify(value)} instead of ${JSON.stringify(text)}`);
}

/** Collects uncaught page errors and Flutter framework errors from the console. */
function collectErrors(page) {
  const errors = [];
  page.on('pageerror', (e) => errors.push(`pageerror: ${e.message}`));
  page.on('console', (m) => {
    if (m.type() === 'error' && !/Failed to load resource|CORS|favicon|net::ERR/.test(m.text())) errors.push(m.text().slice(0, 300));
  });
  return errors;
}

/** Records API calls: { method, path, status }. */
function watchApi(page) {
  const calls = [];
  page.on('response', (r) => {
    const u = new URL(r.url());
    if (u.pathname.startsWith('/api/') && r.request().method() !== 'OPTIONS') {
      calls.push({ method: r.request().method(), path: u.pathname.replace(/^\/api\/customer\/v1/, ''), query: u.search, status: r.status() });
    }
  });
  return calls;
}

module.exports = { APP, API, db, countries, UAE, hermetic, seed, open, tid, tids, screenText, expectText, expectNoText, scrollTo, tap, type, collectErrors, watchApi, PROD_HOSTS };
