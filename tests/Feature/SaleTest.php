<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_record_sale_with_multiple_products(): void
    {
        $user = User::factory()->create();
        $a = Product::factory()->create(['price' => 150, 'stock' => 10]);
        $b = Product::factory()->create(['price' => 300, 'stock' => 20]);

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $a->id, 'quantity' => 4],
                ['product_id' => $b->id, 'quantity' => 5],
            ],
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('sales', 1);
        $sale = Sale::firstOrFail();
        $this->assertSame($user->id, $sale->user_id);
        $this->assertSame(2100, $sale->total);
        $this->assertDatabaseCount('sale_items', 2);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $a->id,
            'quantity' => 4,
            'unit_price' => 150,
        ]);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $b->id,
            'quantity' => 5,
            'unit_price' => 300,
        ]);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $a->id,
            'user_id' => $user->id,
            'type' => 'sale',
            'quantity' => -4,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $b->id,
            'user_id' => $user->id,
            'type' => 'sale',
            'quantity' => -5,
        ]);
        $this->assertDatabaseHas('products', ['id' => $a->id, 'stock' => 6]);
        $this->assertDatabaseHas('products', ['id' => $b->id, 'stock' => 15]);
    }

    public function test_sale_uses_current_product_price(): void
    {
        $user = User::factory()->create();
        $a = Product::factory()->create(['price' => 100, 'stock' => 10]);

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $a->id, 'quantity' => 5, 'price' => 50, 'unit_price' => 50],
            ],
            'total' => 250,
        ]);

        $response->assertSessionHasNoErrors();

        $sale = Sale::firstOrFail();
        $this->assertSame(500, $sale->total);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $a->id,
            'quantity' => 5,
            'unit_price' => 100,
        ]);
    }

    public function test_user_can_sell_all_remaining_stock(): void
    {
        $user = User::factory()->create();
        $a = Product::factory()->create(['price' => 100, 'stock' => 5]);

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $a->id, 'quantity' => 5],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseHas('products', ['id' => $a->id, 'stock' => 0]);
    }

    public function test_user_cannot_record_sale_when_stock_is_insufficient(): void
    {
        $user = User::factory()->create();
        $a = Product::factory()->create(['price' => 100, 'stock' => 10]);
        $b = Product::factory()->create(['price' => 100, 'stock' => 5]);

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $a->id, 'quantity' => 3],
                ['product_id' => $b->id, 'quantity' => 6],
            ],
        ]);

        $response->assertSessionHasErrors('items.1.quantity');
        $this->assertDatabaseEmpty('sales');
        $this->assertDatabaseEmpty('sale_items');
        $this->assertDatabaseEmpty('stock_movements');
        $this->assertDatabaseHas('products', ['id' => $a->id, 'stock' => 10]);
        $this->assertDatabaseHas('products', ['id' => $b->id, 'stock' => 5]);
    }

    public function test_user_cannot_record_sale_with_duplicate_products(): void
    {
        $user = User::factory()->create();
        $a = Product::factory()->create(['price' => 100, 'stock' => 10]);

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $a->id, 'quantity' => 3],
                ['product_id' => $a->id, 'quantity' => 5],
            ],
        ]);

        $response->assertSessionHasErrors('items.1.product_id');
        $this->assertDatabaseEmpty('sales');
        $this->assertDatabaseEmpty('sale_items');
        $this->assertDatabaseEmpty('stock_movements');
        $this->assertDatabaseHas('products', ['id' => $a->id, 'stock' => 10]);
    }

    public function test_user_cannot_record_sale_of_deleted_product(): void
    {
        $user = User::factory()->create();
        $deleted = Product::factory()->trashed()->create(['stock' => 10]);

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $deleted->id, 'quantity' => 1],
            ],
        ]);

        $response->assertSessionHasErrors('items.0.product_id');
        $this->assertDatabaseEmpty('sales');
        $this->assertDatabaseEmpty('sale_items');
        $this->assertDatabaseEmpty('stock_movements');
        $this->assertDatabaseHas('products', ['id' => $deleted->id, 'stock' => 10]);
    }

    public function test_user_can_view_sale_register(): void
    {
        $user = User::factory()->create();
        Product::factory()->create();
        Product::factory()->trashed()->create();

        $response = $this->actingAs($user)->get(route('sales.create'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('sales/Create')->has('products', 1));
    }
}
