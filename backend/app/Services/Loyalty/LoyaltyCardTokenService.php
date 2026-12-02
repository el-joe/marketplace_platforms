<?php

namespace App\Services\Loyalty;

use App\Models\Customer;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * M1-02: the dynamic member QR of the Nawy card — NOT the public referral link. The payload is
 * NWY1.<base64url {c: customer id, e: expiry unix, n: nonce}>.<HMAC-SHA256 signature>, valid for
 * `loyalty_card_token_ttl_seconds` (default 90; the card refreshes every 60 s) and accepted once at a till
 * (single-use nonce). A screenshot or a shared picture of the QR is useless after it expires.
 */
class LoyaltyCardTokenService
{
    private const PREFIX = 'NWY1';

    /** @return array{token: string, expires_at: string, ttl_seconds: int, qr_svg: string} */
    public function issue(Customer $customer): array
    {
        $ttl = max(30, (int) setting('loyalty_card_token_ttl_seconds', 90));
        $expiresAt = now()->addSeconds($ttl);
        $payload = $this->b64(json_encode(['c' => $customer->id, 'e' => $expiresAt->timestamp, 'n' => Str::random(12)], JSON_THROW_ON_ERROR));
        $token = self::PREFIX.'.'.$payload.'.'.$this->sign($payload);

        return [
            'token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'ttl_seconds' => $ttl,
            'qr_svg' => $this->qrSvg($token),
        ];
    }

    /**
     * The customer a scanned token belongs to, or null when it is forged, expired or already used.
     * $consume=false only checks (no nonce burn).
     */
    public function verify(string $token, bool $consume = true): ?Customer
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3 || $parts[0] !== self::PREFIX || ! hash_equals($this->sign($parts[1]), $parts[2])) {
            return null;
        }

        $data = json_decode($this->unb64($parts[1]), true);
        if (! is_array($data) || ! isset($data['c'], $data['e'], $data['n']) || (int) $data['e'] < now()->timestamp) {
            return null;
        }

        if ($consume && ! Cache::add('loyalty-card-nonce:'.$data['n'], true, now()->addSeconds(max(60, (int) $data['e'] - now()->timestamp + 60)))) {
            return null;
        }

        return Customer::find($data['c']);
    }

    public function looksLikeToken(string $value): bool
    {
        return str_starts_with(trim($value), self::PREFIX.'.');
    }

    private function sign(string $payload): string
    {
        return $this->b64(substr(hash_hmac('sha256', $payload, config('app.key').'|loyalty-card', true), 0, 18));
    }

    private function qrSvg(string $token): string
    {
        $result = (new SvgWriter)->write(new QrCode(
            data: $token,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 240,
            margin: 0,
        ));

        return $result->getDataUri();
    }

    private function b64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function unb64(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'));
    }
}
