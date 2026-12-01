// Shared Playwright fixtures: hermetic network, one local customer per worker.
const base = require('@playwright/test');
const app = require('./app');
const { client, LISTING, SONY_PDP } = require('./api');

const test = base.test.extend({
  context: async ({ context }, use) => {
    await app.hermetic(context);
    await use(context);
    base.expect(context.__prodRequests || [], 'no request may reach production').toEqual([]);
  },

  /** The worker's own customer (qa+e2e<N>@nawy.test), reset when the worker starts. */
  account: [
    async ({}, use, workerInfo) => {
      await use(app.db('seed', String(workerInfo.parallelIndex)));
    },
    { scope: 'worker', timeout: 60_000 },
  ],

  /** API client for that customer, with an empty cart. */
  api: async ({ account }, use) => {
    const api = client(account);
    await api.clearCart();
    await use(api);
  },

  /** A throwaway customer for tests that change the password or delete the account. */
  throwaway: async ({}, use, testInfo) => {
    await use(app.db('seed', `x${testInfo.parallelIndex}-${Date.now().toString(36)}`));
  },

  /** Boot the app signed in as the worker's customer. */
  signedIn: async ({ page, account }, use) => {
    await use((route = '/account', opts = {}) => app.open(page, route, { user: account, ...opts }));
  },

  /** Boot the app as a guest (country and language already chosen). */
  guest: async ({ page }, use) => {
    await use((route = '/home', opts = {}) => app.open(page, route, opts));
  },
});

module.exports = { test, expect: base.expect, ...app, client, LISTING, SONY_PDP };
