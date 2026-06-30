<?php

declare(strict_types=1);


namespace App\Console\Commands;

use App\Jobs\SyncCartsPageJob;
use App\Models\Affiliate;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

class SyncOrdersCommand extends Command
{
    protected $signature = 'orders:sync';
    protected $description = 'Sync users as affiliates, products, and carts as orders from FakeStoreAPI';

    public function handle(): void
    {
        $this->info('Starting sync process...');

        $this->syncAffiliates();
        $this->syncProducts();
        $this->dispatchCartSyncJobs();

        $this->info('Sync process completed. Jobs have been dispatched.');
    }

    protected function syncAffiliates(): void
    {
        $this->info('Syncing affiliates...');
        
        $executed = RateLimiter::attempt(
            'fakestore_api_calls',
            5,
            function () {
                $response = Http::timeout(10)->get('https://fakestoreapi.com/users');
                if ($response->failed()) {
                    $this->error('Failed to fetch users from API.');
                    return;
                }

                $users = $response->json();
                $affiliates = [];

                foreach ($users as $user) {
                    $firstname = $user['name']['firstname'] ?? '';
                    $lastname = $user['name']['lastname'] ?? '';
                    $fullName = trim($firstname . ' ' . $lastname);

                    $affiliates[] = [
                        'id' => $user['id'],
                        'name' => $fullName ?: $user['username'],
                        'email' => $user['email'],
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (!empty($affiliates)) {
                    Affiliate::upsert($affiliates, ['id'], ['name', 'email', 'status', 'updated_at']);
                }
            },
            10
        );

        if (!$executed) {
            $this->warn('Rate limit exceeded. Retrying affiliate sync in 10 seconds...');
            sleep(10);
            $this->syncAffiliates();
        }
    }

    protected function syncProducts(): void
    {
        $this->info('Syncing products...');

        $executed = RateLimiter::attempt(
            'fakestore_api_calls',
            5,
            function () {
                $response = Http::timeout(10)->get('https://fakestoreapi.com/products');
                if ($response->failed()) {
                    $this->error('Failed to fetch products from API.');
                    return;
                }

                $products = $response->json();
                $productsData = [];

                foreach ($products as $product) {
                    $productsData[] = [
                        'id' => $product['id'],
                        'title' => $product['title'],
                        'price' => (float) $product['price'],
                        'description' => $product['description'] ?? '',
                        'category' => $product['category'] ?? '',
                        'image' => $product['image'] ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (!empty($productsData)) {
                    Product::upsert($productsData, ['id'], ['title', 'price', 'description', 'category', 'image', 'updated_at']);
                }
            },
            10
        );

        if (!$executed) {
            $this->warn('Rate limit exceeded. Retrying product sync in 10 seconds...');
            sleep(10);
            $this->syncProducts();
        }
    }

    protected function dispatchCartSyncJobs(): void
    {
        $this->info('Determining cart pagination and dispatching jobs...');

        $executed = RateLimiter::attempt(
            'fakestore_api_calls',
            5,
            function () {
                $response = Http::timeout(10)->get('https://fakestoreapi.com/carts');
                if ($response->failed()) {
                    $this->error('Failed to fetch carts list for pagination.');
                    return;
                }

                $carts = $response->json();
                $totalCarts = count($carts);
                $limit = 5;
                $totalPages = (int) ceil($totalCarts / $limit);

                $this->info("Total carts found: {$totalCarts}. Dispatching {$totalPages} sync jobs (limit={$limit}).");

                for ($page = 1; $page <= $totalPages; $page++) {
                    SyncCartsPageJob::dispatch($page, $limit);
                }
            },
            10
        );

        if (!$executed) {
            $this->warn('Rate limit exceeded. Retrying job dispatch in 10 seconds...');
            sleep(10);
            $this->dispatchCartSyncJobs();
        }
    }
}
