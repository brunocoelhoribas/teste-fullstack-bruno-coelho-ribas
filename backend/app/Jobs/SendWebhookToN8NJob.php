<?php

declare(strict_types=1);


namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class SendWebhookToN8NJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public function __construct(protected array $payload) {}

    public function backoff(): array
    {
        return [10, 30, 90]; 
    }

    public function handle(): void
    {
        $baseUrl = config('services.n8n.webhook_url');

        if (empty($baseUrl)) {
            return; 
        }

        $newStatus = $this->payload['new_status'] ?? '';
        $endpoint = '';

        if ($newStatus === 'approved') {
            $endpoint = '/webhook/order-approved';
        } elseif ($newStatus === 'cancelled') {
            $endpoint = '/webhook/order-cancelled';
        } else {
            return; // We only dispatch webhooks for approved and cancelled statuses
        }

        $url = rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');

        $response = Http::timeout(10)->post($url, $this->payload);

        if ($response->failed()) {
            throw new \RuntimeException("Webhook failed. Status code: " . $response->status());
        }
    }
}
