// Thin client for arranging test data through the LOCAL backend.
const { API } = require('./app');

const LISTING = {
  sony: '84815e43-7f1f-41ea-b8d9-57c2c2905f83', // QA-SONY-XM5, AED 1,199 (was 1,499), colour variant
  nescafe: '5ac63005-e312-4761-a9c7-d67dd4dacc04', // QA-NESCAFE-200, AED 39
  bosch: 'be8f1519-58d1-4d31-8e98-9bcec8db0fe7', // car battery, AED 120 (low stock: never order it)
};
const SONY_PDP = `/p/1c6a7c66-471d-48ab-afef-881ae8be0d5b--${LISTING.sony}`;

function client(user, site = 'uae') {
  const base = `${API}/api/customer/v1/${site}`;
  async function call(method, path, body, { ok = true } = {}) {
    const headers = { Accept: 'application/json', 'X-Locale': 'en' };
    if (user) headers.Authorization = `Bearer ${user.accessToken}`;
    if (body) headers['Content-Type'] = 'application/json';
    const res = await fetch(base + path, { method, headers, body: body ? JSON.stringify(body) : undefined });
    const json = await res.json().catch(() => ({}));
    if (ok && !res.ok) throw new Error(`${method} ${path} -> ${res.status} ${JSON.stringify(json).slice(0, 300)}`);
    return { status: res.status, body: json, data: json.data };
  }
  const self = {
    call,
    cart: async () => (await call('GET', '/cart')).data,
    clearCart: () => call('DELETE', '/cart', undefined, { ok: false }),
    addToCart: (listing = LISTING.nescafe, quantity = 1) => call('POST', '/cart/items', { vendor_listing_id: listing, quantity }),
    async placeOrder(listing = LISTING.nescafe, quantity = 1) {
      await self.clearCart();
      await self.addToCart(listing, quantity);
      const gateways = (await call('GET', '/payment-gateways')).data.gateways;
      const cod = gateways.find((g) => g.gateway_code === 'cod');
      const body = { address_id: user.addressId, country_payment_gateway_id: cod.id, idempotency_key: `e2e-${Date.now()}-${Math.random()}` };
      let res = await call('POST', '/checkout/place-order', body, { ok: false });
      // place-order is throttled 5/min per customer.
      if (res.status === 429) {
        await new Promise((r) => setTimeout(r, 61_000));
        res = await call('POST', '/checkout/place-order', body, { ok: false });
      }
      if (res.status >= 300) throw new Error(`place-order ${res.status} ${JSON.stringify(res.body).slice(0, 300)}`);
      const d = res.data;
      return d.order_number || d.order?.order_number;
    },
  };
  return self;
}

module.exports = { client, LISTING, SONY_PDP };
