<?php

declare(strict_types=1);


namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Affiliate;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatusStateMachineTest extends TestCase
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
            'price' => 99.99,
        ]);
    }

    public function test_order_transitions_from_pending_to_approved(): void
    {
        $order = Order::create([
            'id' => 101,
            'affiliate_id' => $this->affiliate->id,
            'status' => OrderStatus::PENDING,
        ]);

        $response = $this->postJson("/api/orders/{$order->id}/status", [
            'status' => 'approved',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::APPROVED, $order->fresh()->status);
        
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'previous_status' => 'pending',
            'new_status' => 'approved',
        ]);
    }

    public function test_order_transitions_from_pending_to_cancelled(): void
    {
        $order = Order::create([
            'id' => 102,
            'affiliate_id' => $this->affiliate->id,
            'status' => OrderStatus::PENDING,
        ]);

        $response = $this->postJson("/api/orders/{$order->id}/status", [
            'status' => 'cancelled',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::CANCELLED, $order->fresh()->status);
    }

    public function test_order_transitions_from_approved_to_refunded(): void
    {
        $order = Order::create([
            'id' => 103,
            'affiliate_id' => $this->affiliate->id,
            'status' => OrderStatus::APPROVED,
        ]);

        $response = $this->postJson("/api/orders/{$order->id}/status", [
            'status' => 'refunded',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(OrderStatus::REFUNDED, $order->fresh()->status);
    }

    public function test_invalid_transitions_are_rejected_with_422(): void
    {
        $order = Order::create([
            'id' => 104,
            'affiliate_id' => $this->affiliate->id,
            'status' => OrderStatus::CANCELLED,
        ]);

        // Attempting to transition from cancelled to approved
        $response = $this->postJson("/api/orders/{$order->id}/status", [
            'status' => 'approved',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
        $this->assertEquals(OrderStatus::CANCELLED, $order->fresh()->status);
    }
}
