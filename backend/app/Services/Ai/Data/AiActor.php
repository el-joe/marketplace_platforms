<?php

namespace App\Services\Ai\Data;

/**
 * Who is using an AI feature, from which panel — used for metering, limits, credits and the hashed
 * OpenAI `safety_identifier`. Never carries names, emails or phones.
 */
final class AiActor
{
    public function __construct(
        public readonly string $panel,
        public readonly ?string $type,
        public readonly ?string $id,
        public readonly ?string $countryId = null,
    ) {}

    public static function admin(?object $admin): self
    {
        return new self('admin', 'admin', $admin?->getKey() ? (string) $admin->getKey() : null);
    }

    public static function vendor(?object $vendor): self
    {
        return new self('partner', 'vendor', $vendor?->getKey() ? (string) $vendor->getKey() : null);
    }

    public static function marketer(?object $marketer): self
    {
        return new self('marketer', 'marketer', $marketer?->getKey() ? (string) $marketer->getKey() : null);
    }

    public static function travelAgency(?object $agency): self
    {
        return new self('travel', 'travel_agency', $agency?->getKey() ? (string) $agency->getKey() : null);
    }

    /** A signed-in customer, or a guest identified by a hashed device/IP key. */
    public static function storefront(?object $customer, ?string $guestKey, ?string $countryId): self
    {
        return $customer
            ? new self('storefront', 'customer', (string) $customer->getKey(), $countryId)
            : new self('storefront', 'guest', $guestKey ? hash('sha256', $guestKey) : null, $countryId);
    }

    public static function system(): self
    {
        return new self('system', 'system', null);
    }

    public function isGuest(): bool
    {
        return $this->type === 'guest';
    }

    public function key(): string
    {
        return ($this->type ?? 'anon').':'.($this->id ?? 'anon');
    }

    /** OpenAI safety_identifier: stable, privacy-preserving hash (≤ 128 chars). */
    public function safetyIdentifier(): string
    {
        return hash('sha256', 'nawy:'.$this->key());
    }
}
