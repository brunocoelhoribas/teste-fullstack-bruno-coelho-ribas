<?php

declare(strict_types=1);


namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Affiliate;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class OrderMetricsCacheTest extends TestCase
{
    use RefreshDatabase;

    protected Affiliate $affiliate;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Http::fake();

        $this->affiliate = Affiliate::create([
            'id' => 1,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'status' => 'active',
        ]);

        $this->product = Product::create([
            'id' => 1,
            'title' => 'Test Product',
            'price' => 50.00,
        ]);
    }

    public function test_metrics_endpoint_uses_cache_and_invalidates_on_status_change(): void
    {
        Order::create([
            'id' => 201,
            'affiliate_id' => $this->affiliate->id,
            'status' => OrderStatus::PENDING,
        ]);

        Cache::forget('order_metrics');

        // First call - should load from database and cache the result
        $response1 = $this->getJson('/api/orders/metrics');
        $response1->assertStatus(200);
        $response1->assertJsonPath('meta.source', 'database');
        $this->assertTrue(Cache::has('order_metrics'));

        // Second call - should load from cache
        $response2 = $this->getJson('/api/orders/metrics');
        $response2->assertStatus(200);
        $response2->assertJsonPath('meta.source', 'cache');

        // Transition order to approved - should invalidate cache
        $this->postJson("/api/orders/201/status", [
            'status' => 'approved',
        ])->assertStatus(200);

        $this->assertFalse(Cache::has('order_metrics'));

        // Third call after invalidation - should hit database again
        $response3 = $this->getJson('/api/orders/metrics');
        $response3->assertStatus(200);
        $response3->assertJsonPath('meta.source', 'database');
    }
}
