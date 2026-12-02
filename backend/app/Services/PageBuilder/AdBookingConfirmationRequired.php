<?php

namespace App\Services\PageBuilder;

use App\Models\PaidAdBooking;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * A page-builder action would break active paid-ad bookings and has not been confirmed yet.
 * Rendered as the same 409 payload the block delete/hide endpoints already return.
 */
class AdBookingConfirmationRequired extends RuntimeException
{
    /**
     * @param  Collection<int, PaidAdBooking>  $bookings
     */
    public function __construct(
        public readonly Collection $bookings,
        string $message,
        public readonly ?string $hint = null,
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'requires_confirmation' => true,
            'booking_count' => $this->bookings->count(),
            'message' => $this->getMessage(),
            'hint' => $this->hint,
            'bookings' => $this->bookings->map(fn ($booking) => [
                'reference' => $booking->booking_reference,
                'advertiser' => $booking->vendor->store_name ?? $booking->marketer->name ?? null,
                'status' => $booking->status->label(),
                'booked_until' => optional(admin_tz($booking->booked_until))->format('Y-m-d'),
            ])->values(),
        ], 409);
    }
}
