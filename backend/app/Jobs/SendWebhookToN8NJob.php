<?php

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
        $url = config('services.n8n.webhook_url');

        if (empty($url)) {
            return; 
        }

        $response = Http::timeout(10)->post($url, $this->payload);

        if ($response->failed()) {
            throw new \RuntimeException("Webhook failed. Status code: " . $response->status());
        }
    }
}
