<?php

namespace App\Services\Ai\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A friendly, localized refusal: AI switched off, budget reached, no credits, limit reached, unsafe input,
 * provider not configured or provider failure. Rendered as JSON (never a 500 page) by render().
 */
class AiUnavailableException extends RuntimeException
{
    public const DISABLED = 'disabled';

    public const BUDGET = 'budget';

    public const NOT_CONFIGURED = 'not_configured';

    public const NO_CREDITS = 'no_credits';

    public const LIMIT = 'limit';

    public const LOGIN_REQUIRED = 'login_required';

    public const UNSAFE = 'unsafe';

    public const PROVIDER = 'provider';

    public function __construct(public readonly string $reason, ?string $message = null, ?\Throwable $previous = null)
    {
        parent::__construct($message ?? __('ai.errors.'.$reason), 0, $previous);
    }

    public function status(): int
    {
        return match ($this->reason) {
            self::DISABLED, self::BUDGET, self::NOT_CONFIGURED, self::PROVIDER => 503,
            self::LIMIT => 429,
            self::LOGIN_REQUIRED => 401,
            self::NO_CREDITS => 402,
            'not_found' => 404,
            default => 422,
        };
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'reason' => $this->reason,
        ], $this->status());
    }
}
