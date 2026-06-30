<?php

declare(strict_types=1);


namespace Tests\Feature;

use App\Jobs\SyncCartsPageJob;
use App\Models\Affiliate;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderSyncCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_command_fetches_and_saves_data_and_dispatches_jobs(): void
    {
        Queue::fake();

        Http::fake([
            'https://fakestoreapi.com/users' => Http::response([
                [
                    'id' => 1,
                    'email' => 'john@gmail.com',
                    'username' => 'johnd',
                    'name' => ['firstname' => 'john', 'lastname' => 'doe'],
                ]
            ], 200),
            'https://fakestoreapi.com/products' => Http::response([
                [
                    'id' => 10,
                    'title' => 'Vite T-Shirt',
                    'price' => 19.99,
                    'description' => 'Cool t-shirt',
                    'category' => 'clothing',
                    'image' => 'https://fakestoreapi.com/img/tshirt.png',
                ]
            ], 200),
            'https://fakestoreapi.com/carts' => Http::response([
                [
                    'id' => 50,
                    'userId' => 1,
                    'date' => '2020-03-02T00:00:00.000Z',
                    'products' => [
                        ['productId' => 10, 'quantity' => 2]
                    ]
                ]
            ], 200),
        ]);

        $this->artisan('orders:sync')
            ->expectsOutput('Starting sync process...')
            ->expectsOutput('Syncing affiliates...')
            ->expectsOutput('Syncing products...')
            ->expectsOutput('Determining cart pagination and dispatching jobs...')
            ->assertExitCode(0);

        // Assert affiliates were synced and stored
        $this->assertDatabaseHas('affiliates', [
            'id' => 1,
            'name' => 'john doe',
            'email' => 'john@gmail.com',
        ]);

        // Assert products were synced and stored
        $this->assertDatabaseHas('products', [
            'id' => 10,
            'title' => 'Vite T-Shirt',
            'price' => 19.99,
        ]);

        // Assert that the page job was dispatched
        Queue::assertPushed(SyncCartsPageJob::class, static function ($job) {
            return $job->page === 1;
        });
    }
}
