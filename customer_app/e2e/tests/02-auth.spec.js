// Runs serially: login/register/OTP throttles are shared per IP (no auth), so
// these are the only tests that use the real forms.
const { test, expect, open, seed, db, client, tid, tap, type, expectText, expectNoText, watchApi, APP } = require('../support/fixtures');

test.describe.configure({ mode: 'serial' });

/** Press a submit button and wait for the API; sits out a 429 once. */
async function submit(page, buttonId, path) {
  test.setTimeout(180_000);
  const send = async () => {
    const [res] = await Promise.all([
      page.waitForResponse((r) => r.url().includes(path) && r.request().method() === 'POST'),
      tap(page, buttonId),
    ]);
    return res;
  };
  let res = await send();
  if (res.status() === 429) {
    await page.waitForTimeout((Number(res.headers()['retry-after'] || 60) + 1) * 1000);
    res = await send();
  }
  return res;
}

test('a guest sees the guest account and protected routes send them to login', async ({ page }) => {
  await open(page, '/account');
  await expect(tid(page, 'account.login')).toBeVisible();
  await page.goto(`${APP}/#/account/orders`);
  await expect(tid(page, 'login.submit')).toBeAttached();
  expect(page.url()).toContain('from=');
});

test('empty login form shows validation errors and sends nothing', async ({ page }) => {
  const calls = watchApi(page);
  await open(page, '/auth/login');
  await tap(page, 'login.submit');
  await expectText(page, /Enter your email or mobile number|required/i);
  expect(calls.filter((c) => c.path.includes('auth/login'))).toHaveLength(0);
});

test('wrong password shows a friendly error and stays on the form', async ({ page, account }) => {
  await open(page, '/auth/login');
  await type(page, 'login.email', account.email);
  await type(page, 'login.password', 'Wrong@99999');
  const res = await submit(page, 'login.submit', 'auth/login');
  expect(res.status()).toBe(401);
  await expectText(page, /Incorrect email\/mobile number or password/);
  await expect(tid(page, 'login.submit')).toBeAttached();
});

test('login returns to the protected page, and logout returns to guest', async ({ page, account }) => {
  await open(page, '/account/wallet');
  await type(page, 'login.email', account.email);
  await type(page, 'login.password', account.password);
  expect((await submit(page, 'login.submit', 'auth/login')).status()).toBe(200);
  await expect(tid(page, 'wallet.balance').or(tid(page, 'wallet.redeem')).first()).toBeAttached();
  // The session survives a reload.
  await page.goto(`${APP}/#/account`);
  await page.reload();
  await expectText(page, new RegExp(`Hi, ${account.name}`));
  const { scrollTo } = require('../support/fixtures');
  await scrollTo(page, 'account.logout');
  await tap(page, 'account.logout');
  await tap(page, 'logout.confirm');
  await expect(tid(page, 'account.login')).toBeAttached();
  await page.reload();
  await expect(tid(page, 'account.login')).toBeAttached();
});

test('sign up with a new email creates the account and signs in', async ({ page }) => {
  const email = `qa+e2esignup-${Date.now().toString(36)}@nawy.test`;
  await open(page, '/auth/signup');
  await type(page, 'signup.name', 'QA Signup');
  await type(page, 'signup.email', email);
  await type(page, 'signup.password', 'Test@12345');
  const res = await submit(page, 'signup.submit', 'auth/register');
  expect(res.status()).toBe(201);
  await expectText(page, /QA Signup|Account|Home/);
  await page.goto(`${APP}/#/account`);
  await expectText(page, /Hi, QA Signup/);
});

test('sign up with a taken email shows the server field error', async ({ page, account }) => {
  await open(page, '/auth/signup');
  await type(page, 'signup.name', 'QA Dup');
  await type(page, 'signup.email', account.email);
  await type(page, 'signup.password', 'Test@12345');
  const res = await submit(page, 'signup.submit', 'auth/register');
  expect(res.status()).toBe(422);
  await expectText(page, /already been taken|already in use|already/i);
});

test('forgot password sends an OTP and opens the reset form', async ({ page, account }) => {
  await open(page, '/auth/login');
  await tap(page, 'login.forgot');
  await type(page, 'forgot.email', account.email);
  const res = await submit(page, 'forgot.submit', 'otp/send');
  expect(res.status()).toBe(200);
  await expect(tid(page, 'reset.submit')).toBeAttached();
  await expect(tid(page, 'reset.password')).toBeAttached();
});

test('an expired access token is refreshed without losing the session', async ({ page, account }) => {
  const calls = watchApi(page);
  await open(page, '/account/wallet', { user: { accessToken: 'expired.invalid.token', refreshToken: db('seed', 'refresh').refreshToken } });
  await expectText(page, /Available balance/);
  expect(calls.some((c) => c.path.includes('auth/refresh-token') && c.status === 200)).toBeTruthy();
});

test('a dead session drops to guest and sends the user to login', async ({ page }) => {
  await open(page, '/account/orders', { user: { accessToken: 'bad.access.token', refreshToken: 'bad.refresh.token' } });
  await expect(tid(page, 'login.submit')).toBeAttached();
  await page.goto(`${APP}/#/account`);
  await expect(tid(page, 'account.login')).toBeAttached();
});

test('a session that dies while browsing shows the guest state on the next call', async ({ page }) => {
  const user = db('seed', 'expiry');
  await open(page, '/account', { user });
  await expectText(page, /Hi, QA Worker expiry/);
  // Kill both tokens server-side by changing nothing client-side: logout via API
  // blacklists the access token; the refresh token is rotated away.
  const api = client(user);
  await api.call('POST', '/auth/refresh-token', { refresh_token: user.refreshToken });
  await api.call('POST', '/auth/logout');
  await tap(page, 'account.wallet');
  await expect(tid(page, 'login.submit').or(tid(page, 'account.login')).first()).toBeAttached();
});
