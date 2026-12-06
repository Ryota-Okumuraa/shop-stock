<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_record_purchase(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $response = $this->actingAs($user)->post(route('products.stock-movements.store', $product), [
            'type' => 'purchase',
            'quantity' => 10,
        ]);

        $response->assertRedirect(route('products.show', $product));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 15]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'purchase',
            'quantity' => 10,
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_record_disposal(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $response = $this->actingAs($user)->post(route('products.stock-movements.store', $product), [
            'type' => 'disposal',
            'quantity' => 3,
        ]);

        $response->assertRedirect(route('products.show', $product));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 2]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'disposal',
            'quantity' => -3,
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_record_negative_adjustment(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->actingAs($user)->post(route('products.stock-movements.store', $product), [
            'type' => 'adjustment',
            'quantity' => -5,
        ]);

        $response->assertRedirect(route('products.show', $product));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'quantity' => -5,
            'user_id' => $user->id,
        ]);
    }

    public function test_user_cannot_record_disposal_more_than_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->actingAs($user)->post(route('products.stock-movements.store', $product), [
            'type' => 'disposal',
            'quantity' => 15,
        ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
        $this->assertDatabaseEmpty('stock_movements');
    }

    public function test_user_cannot_record_zero_adjustment(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->actingAs($user)->post(route('products.stock-movements.store', $product), [
            'type' => 'adjustment',
            'quantity' => 0,
        ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
        $this->assertDatabaseEmpty('stock_movements');
    }

    public function test_user_cannot_record_sale_from_stock_form(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->actingAs($user)->post(route('products.stock-movements.store', $product), [
            'type' => 'sale',
            'quantity' => 5,
        ]);

        $response->assertSessionHasErrors('type');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
        $this->assertDatabaseEmpty('stock_movements');
    }

    public function test_guest_cannot_record_stock_movement(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->post(route('products.stock-movements.store', $product), [
            'type' => 'purchase',
            'quantity' => 5,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
        $this->assertDatabaseEmpty('stock_movements');
    }

    public function test_user_can_record_disposal_of_all_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->actingAs($user)->post(route('products.stock-movements.store', $product), [
            'type' => 'disposal',
            'quantity' => 10,
        ]);

        $response->assertRedirect(route('products.show', $product));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 0]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'disposal',
            'quantity' => -10,
            'user_id' => $user->id,
        ]);
    }
}
