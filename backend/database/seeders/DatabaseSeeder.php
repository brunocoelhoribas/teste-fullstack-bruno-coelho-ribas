<?php

declare(strict_types=1);


namespace Database\Seeders;

use App\Models\Affiliate;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::disableQueryLog();

        // Evita conflitos de chaves se rodado após sincronização ou múltiplas vezes
        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        DB::table('order_status_logs')->truncate();
        DB::table('order_items')->truncate();
        DB::table('orders')->truncate();
        \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

        $affiliates = [];
        for ($i = 1; $i <= 10; $i++) {
            $affiliates[] = [
                'id' => $i,
                'name' => "Affiliate {$i}",
                'email' => "affiliate{$i}@example.com",
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        Affiliate::upsert($affiliates, ['id'], ['name', 'email', 'status', 'updated_at']);

        $products = [];
        for ($i = 1; $i <= 20; $i++) {
            $products[] = [
                'id' => $i,
                'title' => "Product {$i}",
                'price' => random_int(1000, 15000) / 100,
                'description' => "Description for product {$i}",
                'category' => "Category " . (($i % 4) + 1),
                'image' => "https://fakestoreapi.com/img/81fPKd-2AYL._AC_SL1500_.jpg",
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        Product::upsert($products, ['id'], ['title', 'price', 'description', 'category', 'image', 'updated_at']);

        $statuses = ['approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'pending', 'pending', 'cancelled', 'refunded'];
        
        $totalOrders = 500000;
        $orderChunk = [];
        $itemChunk = [];
        $chunkSize = 5000;

        for ($i = 1; $i <= $totalOrders; $i++) {
            $status = $statuses[array_rand($statuses)];
            $createdAt = now()->subSeconds(random_int(0, 365 * 24 * 60 * 60));

            $orderChunk[] = [
                'id' => $i,
                'affiliate_id' => random_int(1, 10),
                'status' => $status,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
                'deleted_at' => null,
            ];

            $itemCount = random_int(1, 2);
            $addedProducts = [];
            for ($j = 0; $j < $itemCount; $j++) {
                $productId = random_int(1, 20);
                if (in_array($productId, $addedProducts, true)) {
                    continue;
                }
                $addedProducts[] = $productId;
                $productPrice = $products[$productId - 1]['price'];
                $itemChunk[] = [
                    'order_id' => $i,
                    'product_id' => $productId,
                    'quantity' => random_int(1, 5),
                    'price' => $productPrice,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];
            }

            if ($i % $chunkSize === 0) {
                DB::table('orders')->insert($orderChunk);
                DB::table('order_items')->insert($itemChunk);
                $orderChunk = [];
                $itemChunk = [];
            }
        }

        if (!empty($orderChunk)) {
            DB::table('orders')->insert($orderChunk);
            DB::table('order_items')->insert($itemChunk);
        }
    }
}
