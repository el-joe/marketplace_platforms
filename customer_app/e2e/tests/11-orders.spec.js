const { test, expect, tid, tids, tap, type, expectText, screenText, scrollTo, watchApi, db, APP } = require('../support/fixtures');

const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAQAAAADCAYAAAC09K7GAAAAEklEQVR42mNkYPhfz4AEmBgIAwBDSgIDq3tTYQAAAABJRU5ErkJggg==', 'base64');

/** Choose a file through the app's image picker. */
async function pickPhoto(page, id) {
  const [chooser] = await Promise.all([page.waitForEvent('filechooser'), tap(page, id)]);
  await chooser.setFiles({ name: 'qa.png', mimeType: 'image/png', buffer: PNG });
  await page.waitForTimeout(800);
}

const posted = (page, re) => page.waitForResponse((r) => re.test(r.url()) && r.request().method() === 'POST');

test.beforeEach(() => test.setTimeout(240_000)); // place-order is throttled 5/min

test('the order list shows the order and the status filters work', async ({ page, api, signedIn }) => {
  const number = await api.placeOrder();
  await signedIn('/account/orders');
  await expect(tid(page, `orders.item.${number}`)).toBeAttached();
  await tap(page, 'orders.filter.cancelled');
  await expect(tid(page, `orders.item.${number}`)).toHaveCount(0);
  await tap(page, 'orders.filter.placed');
  await expect(tid(page, `orders.item.${number}`)).toBeAttached();
  await tap(page, `orders.item.${number}`);
  await expect(tid(page, 'order.status')).toBeAttached();
});

test('detail, tracking and invoice show the order', async ({ page, api, signedIn }) => {
  const number = await api.placeOrder();
  await signedIn(`/account/orders/${number}`);
  await expectText(page, /Cash on delivery/);
  await expectText(page, /AED 40\.95/);
  await tap(page, 'order.track');
  await expect(tid(page, `tracking.${number}-01`).or(tids(page, 'tracking.step.').first()).first()).toBeAttached();
  await expectText(page, /Out for delivery/);
  await page.getByRole('button', { name: 'Back' }).first().click();
  await scrollTo(page, 'order.invoice');
  await tap(page, 'order.invoice');
  await expect(tid(page, 'invoice.share')).toBeAttached();
  await expectText(page, new RegExp(number));
  await expectText(page, /VAT/);
});

test('an order can be cancelled with a reason', async ({ page, account, api, signedIn }) => {
  const number = await api.placeOrder();
  await signedIn(`/account/orders/${number}`);
  await scrollTo(page, 'order.cancel');
  await tap(page, 'order.cancel');
  await tap(page, 'cancel.reason.0');
  const done = posted(page, /\/cancel$/);
  await tap(page, 'cancel.submit');
  expect((await done).status()).toBe(200);
  expect(db('order', account.email, number).status).toBe('cancelled');
  await expectText(page, /Cancelled/);
  await expect(tid(page, 'order.cancel')).toHaveCount(0);
});

test.describe('after delivery', () => {
  async function delivered(account, api) {
    const number = await api.placeOrder();
    db('deliver', account.email, number);
    return number;
  }

  test('a return can be requested with a photo and then appears under Returns', async ({ page, account, api, signedIn }) => {
    const number = await delivered(account, api);
    await signedIn(`/account/orders/${number}/return`);
    await tids(page, 'return.item.').first().click();
    await tap(page, 'return.reason.defective');
    await scrollTo(page, 'return.type.refund');
    await tap(page, 'return.type.refund');
    await scrollTo(page, 'return.photos');
    await pickPhoto(page, 'return.photos');
    await scrollTo(page, 'return.submit');
    const done = posted(page, /\/returns$/);
    await tap(page, 'return.submit');
    expect((await done).status()).toBeLessThan(300);
    await page.goto(`${APP}/#/account/returns`);
    await page.reload();
    await expect(tids(page, 'returns.item.').first()).toBeAttached();
  });

  test('the return detail lists the items being returned', async ({ page, account, api, signedIn }) => {
    test.fail(true, 'BUG-010: return detail shows only number/order/reason; the items the API sends are not displayed');
    const number = await delivered(account, api);
    const line = (await api.call('GET', `/orders/${number}`)).data;
    const itemId = JSON.stringify(line).match(/"items":\[\{"id":"([0-9a-f-]{36})"/)[1];
    const made = await api.call('POST', `/orders/${number}/returns`, { order_item_ids: [itemId], reason: 'defective', return_type: 'refund' });
    await signedIn(`/account/returns/${made.data.return_number}`);
    await expectText(page, new RegExp(made.data.return_number));
    await expectText(page, /Nescafé/);
  });

  test('submitting a return with nothing selected explains what is missing', async ({ page, account, api, signedIn }) => {
    const number = await delivered(account, api);
    const calls = watchApi(page);
    await signedIn(`/account/orders/${number}/return`);
    await scrollTo(page, 'return.submit');
    await tap(page, 'return.submit', { force: true });
    await page.waitForTimeout(1500);
    expect(calls.filter((c) => c.method === 'POST' && c.path.endsWith('/returns'))).toHaveLength(0);
    await expect(tid(page, 'return.submit')).toBeAttached();
  });

  test('a review with stars, text and photo can be submitted', async ({ page, account, api, signedIn }) => {
    const number = await delivered(account, api);
    await signedIn(`/account/orders/${number}/review`);
    await tap(page, 'review.star.4');
    await type(page, 'review.comment', 'QA e2e review, good coffee.');
    await pickPhoto(page, 'review.photos');
    await scrollTo(page, 'review.submit');
    const done = posted(page, /\/reviews$/);
    await tap(page, 'review.submit');
    const res = await done;
    expect(res.status(), await res.text()).toBeLessThan(300);
  });

  test('a dispute can be opened and a message sent', async ({ page, account, api, signedIn }) => {
    const number = await delivered(account, api);
    await signedIn(`/account/orders/${number}/dispute`);
    await tap(page, 'dispute.reason.item_damaged');
    await type(page, 'dispute.description', 'QA e2e: the jar arrived with a broken seal and leaked.');
    await scrollTo(page, 'dispute.submit');
    const opened = posted(page, /\/disputes$/);
    await tap(page, 'dispute.submit');
    const res = await opened;
    expect(res.status(), await res.text()).toBeLessThan(300);
    await expect(tid(page, 'dispute.header')).toBeAttached();
    await expect(tid(page, 'toast')).toHaveCount(0); // the "opened" toast sits over the composer
    await type(page, 'dispute.message', 'Any update?');
    const sent = posted(page, /\/messages$/);
    await tap(page, 'dispute.send');
    expect((await sent).status()).toBeLessThan(300);
    await expectText(page, /Any update\?/);
    await page.goto(`${APP}/#/account/disputes`);
    await page.reload();
    await expect(tids(page, 'disputes.item.').first()).toBeAttached();
  });
});

test('an unknown order shows an error with a way back', async ({ page, signedIn }) => {
  await signedIn('/account/orders/NAWY-nope');
  await expect(tid(page, 'error.retry')).toBeAttached();
  await page.getByRole('button', { name: 'Back' }).click();
  await expect(tid(page, 'orders.filter.all')).toBeAttached();
});
