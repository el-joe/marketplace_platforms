<?php
/**
 * E2E data helper for the LOCAL backend only.
 *
 *   php local-db.php seed <worker>              create/reset qa+e2e<worker>@nawy.test and print JSON
 *   php local-db.php deliver <email> <order>    mark one of that customer's orders delivered
 *   php local-db.php order <email> <order>      print order status/payment info as JSON
 *   php local-db.php state <email>              print wallet / cart / address / order counts
 *   php local-db.php giftcard                   create a new unused gift card
 *
 * Touches only rows owned by qa+e2e* customers (plus new gift cards and a stock
 * top-up of the QA-* listings). It never migrates, truncates or reseeds.
 */

use App\Models\Customer;
use App\Services\WalletService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

$backend = getenv('BACKEND_DIR') ?: realpath(__DIR__.'/../../../backend');
require $backend.'/vendor/autoload.php';
$app = require $backend.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('local') || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Refusing to run: not a local environment/database.\n");
    exit(1);
}

const PASSWORD = 'Test@12345';

function emailGuard(string $email): string
{
    if (! preg_match('/^qa\+e2e[a-z0-9-]*@nawy\.test$/', $email)) {
        fwrite(STDERR, "Refusing to touch $email\n");
        exit(1);
    }

    return $email;
}

function customer(string $email): Customer
{
    return Customer::where('email', emailGuard($email))->firstOrFail();
}

[$_, $action] = $argv;

if ($action === 'seed') {
    $n = preg_replace('/[^a-z0-9-]/', '', $argv[2]);
    $email = emailGuard("qa+e2e$n@nawy.test");
    $country = DB::table('countries')->where('site_code', 'uae')->first();

    $c = Customer::where('email', $email)->first() ?? new Customer(['email' => $email]);
    $c->forceFill([
        'name' => "QA Worker $n",
        'password' => PASSWORD,
        'status' => 'active',
        'country_id' => $country->id,
        'locale' => 'en',
        'referral_code' => $c->referral_code ?: strtoupper(Str::random(8)),
    ])->save();

    // Fresh cart and wishlist every run.
    $cartIds = DB::table('carts')->where('user_id', $c->id)->pluck('id');
    DB::table('cart_items')->whereIn('cart_id', $cartIds)->delete();
    DB::table('carts')->whereIn('id', $cartIds)->delete();
    DB::table('wishlists')->where('customer_id', $c->id)->delete();

    // Exactly one default address.
    $city = DB::table('cities')->where('country_id', $country->id)->where('cod_available', 1)->whereNull('deleted_at')->orderBy('name_en')->first();
    DB::table('addresses')->where('addressable_id', $c->id)->delete();
    $addressId = DB::table('addresses')->insertGetId([
        'addressable_type' => Customer::class, 'addressable_id' => $c->id, 'label' => 'Home',
        'recipient_name' => "QA Worker $n", 'recipient_phone' => '+971501234567',
        'country_id' => $country->id, 'city_id' => $city->id, 'area' => 'Business Bay',
        'street_address' => 'E2E Street 1', 'building' => 'Tower A', 'is_default' => 1,
        'address_type' => 'home', 'created_at' => now(), 'updated_at' => now(),
    ]);

    // Wallet: at least AED 300.
    $wallets = app(WalletService::class);
    $w = $wallets->getOrCreateWallet('customer', $c->id, 'AED');
    if ((float) $w->balance < 300) {
        $wallets->credit($w, 500 - (float) $w->balance, 'admin_adjustment', null, 'QA e2e credit', null,
            ['customer_id' => $c->id, 'direction' => 'credit', 'currency_code' => 'AED']);
    }

    // One unused gift card per run (AED 25, PIN 1234).
    $code = 'QAE2E'.strtoupper(Str::random(11));
    DB::table('gift_cards')->insert([
        'id' => (string) Str::orderedUuid(), 'source' => 'batch', 'code' => $code, 'pin_hash' => Hash::make('1234'),
        'amount' => 25, 'remaining_balance' => 25, 'currency_code' => 'AED', 'status' => 'active',
        'expires_at' => now()->addYear(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    DB::table('notifications')->where('notifiable_id', $c->id)->delete();
    DB::table('notifications')->insert([
        'id' => (string) Str::uuid(), 'type' => 'App\\Notifications\\QaNotice', 'notifiable_type' => Customer::class, 'notifiable_id' => $c->id,
        'data' => json_encode(['title_en' => 'QA: wallet credit', 'title_ar' => 'اختبار: رصيد المحفظة', 'body_en' => 'QA: your wallet was credited.', 'body_ar' => 'اختبار: تم إضافة رصيد.', 'action_type' => 'wallet']),
        'created_at' => now(), 'updated_at' => now(),
    ]);

    // Keep the QA gift-card store batches in stock (purchases consume cards).
    foreach (DB::table('gift_card_batches')->where('name', 'like', 'QA %store batch')->get() as $batch) {
        $free = DB::table('gift_cards')->where('gift_card_batch_id', $batch->id)->where('status', 'active')->whereNull('purchased_by_customer_id')->count();
        for ($i = $free; $i < 5; $i++) {
            DB::table('gift_cards')->insert([
                'id' => (string) Str::orderedUuid(), 'gift_card_batch_id' => $batch->id, 'source' => 'batch', 'code' => 'QASTORE'.strtoupper(Str::random(9)),
                'pin_hash' => Hash::make('1234'), 'amount' => $batch->amount, 'remaining_balance' => $batch->amount, 'currency_code' => $batch->currency_code,
                'status' => 'active', 'expires_at' => now()->addYear(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    // Keep the QA listings orderable (orders reserve stock).
    $qa = DB::table('vendor_listings')->whereIn('vendor_sku', ['QA-NESCAFE-200', 'QA-SONY-XM5'])->pluck('id');
    DB::table('warehouse_inventories')->whereIn('vendor_listing_id', $qa)->where('quantity_available', '<', 20)
        ->update(['quantity_on_hand' => DB::raw('quantity_reserved + 50'), 'updated_at' => now()]);

    // Mint a session without spending the login throttle.
    $access = auth('customer')->setTTL(60)->login($c);
    JWTAuth::factory()->setTTL(43200);
    $refresh = JWTAuth::customClaims(['type' => 'refresh', 'guard' => 'customer'])->fromUser($c);

    echo json_encode([
        'id' => $c->id, 'email' => $email, 'password' => PASSWORD, 'name' => $c->name,
        'accessToken' => $access, 'refreshToken' => $refresh,
        'addressId' => $addressId, 'giftCard' => $code, 'giftPin' => '1234',
        'country' => ['row' => $country->site_code],
    ]);
    exit(0);
}

if ($action === 'giftcard') {
    // A new unused card (AED 25, PIN 1234) for tests that must own their card.
    $code = 'QAE2E'.strtoupper(Str::random(11));
    DB::table('gift_cards')->insert([
        'id' => (string) Str::orderedUuid(), 'source' => 'batch', 'code' => $code, 'pin_hash' => Hash::make('1234'),
        'amount' => 25, 'remaining_balance' => 25, 'currency_code' => 'AED', 'status' => 'active',
        'expires_at' => now()->addYear(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    echo json_encode(['code' => $code, 'pin' => '1234']);
    exit(0);
}

if ($action === 'rejectad') {
    // Set the customer's newest ad to "rejected" (stands in for the moderator).
    $c = customer($argv[2]);
    $ad = DB::table('classified_listings')->where('seller_id', $c->id)->whereNull('deleted_at')->orderByDesc('created_at')->first();
    DB::table('classified_listings')->where('id', $ad->id)->update(['status' => 'rejected', 'rejection_reason' => 'QA e2e: please add details']);
    echo json_encode(['number' => $ad->listing_number]);
    exit(0);
}

if ($action === 'deliver') {
    $c = customer($argv[2]);
    $order = DB::table('orders')->where('customer_id', $c->id)->where('order_number', $argv[3])->first();
    DB::table('orders')->where('id', $order->id)->update(['status' => 'delivered', 'completed_at' => now()]);
    DB::table('sub_orders')->where('order_id', $order->id)->update(['status' => 'delivered', 'shipped_at' => now()->subDay(), 'delivered_at' => now()]);
    DB::table('order_items')->where('order_id', $order->id)->update(['fulfillment_status' => 'delivered', 'return_eligible_until' => now()->addDays(14)]);
    echo json_encode(['ok' => true]);
    exit(0);
}

if ($action === 'order') {
    $c = customer($argv[2]);
    $o = DB::table('orders')->where('customer_id', $c->id)->where('order_number', $argv[3])->first();
    echo json_encode($o ? [
        'status' => $o->status, 'payment_method' => $o->payment_method, 'payment_status' => $o->payment_status,
        'total' => (float) $o->total, 'wallet' => (float) $o->wallet_amount_used, 'coupon' => $o->coupon_code_used,
    ] : null);
    exit(0);
}

if ($action === 'state') {
    $c = customer($argv[2]);
    $cartIds = DB::table('carts')->where('user_id', $c->id)->pluck('id');
    echo json_encode([
        'wallet' => (float) (DB::table('wallets')->where('owner_id', $c->id)->value('balance') ?? 0),
        'cartQty' => (int) DB::table('cart_items')->whereIn('cart_id', $cartIds)->sum('quantity'),
        'wishlist' => DB::table('wishlists')->where('customer_id', $c->id)->count(),
        'addresses' => DB::table('addresses')->where('addressable_id', $c->id)->whereNull('deleted_at')->count(),
        'orders' => DB::table('orders')->where('customer_id', $c->id)->count(),
        'status' => $c->status->value ?? $c->status,
        'name' => $c->name,
    ]);
    exit(0);
}

fwrite(STDERR, "unknown action\n");
exit(1);
