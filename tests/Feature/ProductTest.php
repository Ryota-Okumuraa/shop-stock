<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    // 一覧

    public function test_user_can_view_products(): void
    {
        $user = User::factory()->create();
        Product::factory()->create();

        $response = $this->actingAs($user)->get('/products');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('products/Index')
            ->has('products', 1)
        );
    }

    public function test_guest_cannot_view_products(): void
    {
        $response = $this->get('/products');

        $response->assertRedirect(route('login'));
    }

    // 登録

    public function test_user_can_create_product(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => '中華',
            'price' => 1000,
            'stock' => 0,
            'alert_threshold' => 10,
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['name' => '中華']);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_creating_product_with_stock_records_initial_stock_movement(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => '中華',
            'price' => 1000,
            'stock' => 10,
            'alert_threshold' => 10,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('name', '中華')->firstOrFail();

        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'initial',
            'quantity' => 10,
        ]);
    }

    public function test_user_cannot_create_product_with_duplicate_name(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => '麻辣担']);

        $response = $this->actingAs($user)->post(route('products.store'), [
            'category_id' => $product->category_id,
            'name' => '麻辣担',
            'price' => 1000,
            'stock' => 0,
            'alert_threshold' => 10,
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('products', 1);
    }

    public function test_user_can_create_product_with_same_name_as_deleted_product(): void
    {
        $user = User::factory()->create();
        $deleted = Product::factory()->trashed()->create(['name' => 'ラーメン']);

        $response = $this->actingAs($user)->post(route('products.store'), [
            'category_id' => $deleted->category_id,
            'name' => 'ラーメン',
            'price' => 1000,
            'stock' => 0,
            'alert_threshold' => 10,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['name' => 'ラーメン', 'deleted_at' => null]);
    }

    // 詳細

    public function test_user_can_view_product_detail(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->get(route('products.show', $product));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('products/Show')
            ->where('product.id', $product->id)
            ->has('product.category')
        );
    }

    // 更新

    public function test_user_can_update_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'フレンチ']);

        $response = $this->actingAs($user)->put(route('products.update', $product), [
            'category_id' => $product->category_id,
            'name' => '中華',
            'price' => $product->price,
            'alert_threshold' => $product->alert_threshold,
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => '中華']);
    }

    public function test_user_can_update_product_without_changing_name(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->put(route('products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'price' => $product->price,
            'alert_threshold' => $product->alert_threshold,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('products.index'));
    }

    public function test_user_cannot_update_product_to_existing_name(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => '中華']);
        $product = Product::factory()->create(['name' => 'フレンチ']);

        $response = $this->actingAs($user)->put(route('products.update', $product), [
            'category_id' => $product->category_id,
            'name' => '中華',
            'price' => $product->price,
            'alert_threshold' => $product->alert_threshold,
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'フレンチ']);
    }

    public function test_user_cannot_change_stock_when_updating_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $response = $this->actingAs($user)->put(route('products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'price' => $product->price,
            'alert_threshold' => $product->alert_threshold,
            'stock' => 100,
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    // 削除

    public function test_user_can_delete_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $this->assertSoftDeleted($product);
    }

    public function test_user_can_delete_product_with_stock_movements(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        StockMovement::factory()->for($product)->create();

        $response = $this->actingAs($user)->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $this->assertSoftDeleted($product);
    }
}
