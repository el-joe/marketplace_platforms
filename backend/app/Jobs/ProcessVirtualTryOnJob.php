<?php

namespace App\Jobs;

use App\Enums\AiFeature;
use App\Models\VirtualTryonSession;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\TryOnPrompt;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Virtual try-on on the `ai` queue (PM2 mp-queue-ai, timeout 180 s). Customer photo + product photo go to the image
 * model through AiGateway (switches, budget, metering) with the category-type prompt (TryOnPrompt). The result is
 * stored on the private disk only and served to the owner through a short-lived signed URL; the customer photo is
 * deleted as soon as the result exists. Refusals (unsafe, budget, switched off) fail the session without retries.
 */
class ProcessVirtualTryOnJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 175;

    public array $backoff = [10, 30, 90];

    public function __construct(
        public readonly VirtualTryonSession $session,
        public readonly string $productImagePath,
    ) {}

    public function handle(AiGateway $gateway): void
    {
        $session = $this->session->fresh() ?? $this->session;
        if ($session->isCompleted() || ! $session->customer_photo_path) {
            return;
        }

        $session->update(['status' => 'processing']);

        try {
            $person = Storage::disk('private')->get($session->customer_photo_path);
            $product = $this->productImagePath !== '' && Storage::disk('public')->exists($this->productImagePath)
                ? Storage::disk('public')->get($this->productImagePath)
                : null;

            if (! $person) {
                throw new AiUnavailableException(AiUnavailableException::PROVIDER, 'Customer photo missing.');
            }

            $actor = $session->customer_id
                ? new AiActor('storefront', 'customer', (string) $session->customer_id, $session->country_id)
                : new AiActor('storefront', 'guest', $session->guest_token_hash, $session->country_id);

            $result = $gateway->editImages(AiFeature::Tryon, array_values(array_filter([$person, $product])), TryOnPrompt::for($session->tryon_type), $actor);

            $extension = str_starts_with((string) $result->data, 'RIFF') ? 'webp' : 'jpg';
            $target = 'tryon/results/'.$session->id.'.'.$extension;
            Storage::disk('private')->put($target, $result->data);

            $session->update([
                'status' => 'completed',
                'result_image_path' => $target,
                'provider' => $gateway->provider()->name(),
                'provider_model' => $result->model,
            ]);

            // The customer's own photo is not needed once the result exists.
            $this->deleteCustomerPhoto($session);
        } catch (AiUnavailableException $e) {
            $this->markFailed($session, $e->reason);
        } catch (Throwable $e) {
            Log::error('AI virtual try-on failed', ['session_id' => $session->id, 'error' => $e->getMessage()]);

            if ($this->attempts() >= $this->tries) {
                $this->markFailed($session, class_basename($e));
            } else {
                $session->update(['status' => 'queued']);
            }

            throw $e;
        }
    }

    /** After the last retry fails, the customer's photo is deleted as well. */
    public function failed(?Throwable $exception): void
    {
        $session = $this->session->fresh() ?? $this->session;
        if (! $session->isFailed()) {
            $session->update(['status' => 'failed', 'error_message' => $exception ? class_basename($exception) : null]);
        }
        $this->deleteCustomerPhoto($session);
    }

    private function markFailed(VirtualTryonSession $session, string $reason): void
    {
        $session->update(['status' => 'failed', 'error_message' => $reason]);
        $this->deleteCustomerPhoto($session);
    }

    private function deleteCustomerPhoto(VirtualTryonSession $session): void
    {
        $path = $session->customer_photo_path;

        if ($path) {
            Storage::disk('private')->delete($path);
            $session->update(['customer_photo_path' => null]);
        }
    }
}
