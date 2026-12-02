<?php

namespace App\Services;

use App\Models\Webhook;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookDispatcher
{
    public function dispatch(string $event, array $payload, ?string $clientId = null): void
    {
        $webhooks = Webhook::query()
            ->where('is_active', true)
            ->where(function ($query) use ($clientId) {
                $query->whereNull('client_id');

                if ($clientId) {
                    $query->orWhere('client_id', $clientId);
                }
            })
            ->get();

        foreach ($webhooks as $webhook) {
            if (! $webhook->firesFor($event)) {
                continue;
            }

            try {
                $body = json_encode(['event' => $event, 'data' => $payload, 'sent_at' => now()->toIso8601String()]);
                $signature = hash_hmac('sha256', (string) $body, $webhook->secret);

                Http::timeout(5)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'X-Falcon-Event' => $event,
                        'X-Falcon-Signature' => $signature,
                    ])
                    ->withBody((string) $body, 'application/json')
                    ->post($webhook->url);

                $webhook->forceFill(['last_fired_at' => now()])->save();
            } catch (\Throwable $e) {
                Log::warning('Webhook delivery failed', ['webhook_id' => $webhook->id, 'event' => $event, 'error' => $e->getMessage()]);
            }
        }
    }
}
