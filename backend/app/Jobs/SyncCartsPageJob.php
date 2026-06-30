<?php

declare(strict_types=1);


namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Carbon;

class SyncCartsPageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [10, 30, 60];

    public function __construct(
        public int $page,
        protected int $limit = 5
    ) {}

    public function handle(): void
    {
        $executed = RateLimiter::attempt(
            'fakestore_api_calls',
            5,
            function () {
                $response = Http::timeout(10)->get('https://fakestoreapi.com/carts', [
                    'limit' => $this->limit,
                    'page' => $this->page, 
                ]);

                if ($response->failed()) {
                    throw new \RuntimeException("FakeStore API returned status: " . $response->status());
                }

                $carts = $response->json();
                if (empty($carts)) {
                    return;
                }

                $ordersToUpsert = [];
                $itemsToUpsert = [];

                $productPrices = Product::pluck('price', 'id')->toArray();

                foreach ($carts as $cart) {
                    $cartId = $cart['id'];
                    $userId = $cart['userId'];
                    $date = Carbon::parse($cart['date']);

                    $ordersToUpsert[] = [
                        'id' => $cartId,
                        'affiliate_id' => $userId,
                        'status' => 'pending', 
                        'created_at' => $date,
                        'updated_at' => $date,
                    ];

                    foreach ($cart['products'] as $item) {
                        $productId = $item['productId'];
                        $quantity = $item['quantity'];
                        $price = $productPrices[$productId] ?? 10.00;

                        $itemsToUpsert[] = [
                            'order_id' => $cartId,
                            'product_id' => $productId,
                            'quantity' => $quantity,
                            'price' => $price,
                            'created_at' => $date,
                            'updated_at' => $date,
                        ];
                    }
                }

                if (!empty($ordersToUpsert)) {
                    Order::upsert($ordersToUpsert, ['id'], ['affiliate_id', 'updated_at']);
                    OrderItem::upsert($itemsToUpsert, ['order_id', 'product_id'], ['quantity', 'price', 'updated_at']);
                }
            },
            10 
        );

        if (!$executed) {
            $this->release(10);
        }
    }
}
