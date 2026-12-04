<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_categories(): void
    {
        $user = User::factory()->create();
        Category::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/categories');

        $response->assertOk();
        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('categories/Index')
                ->has('categories', 1)
        );
    }

    public function test_guest_cannot_view_categories(): void
    {
        $response = $this
            ->get('/categories');

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_create_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/categories', [
            'name' => '飲み物',
        ]);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => '飲み物']);
    }

    public function test_user_cannot_create_category_with_duplicate_name(): void
    {
        $user = User::factory()->create();
        $categoryName = '食べ物';
        Category::factory()->create(['name' => $categoryName]);

        $response = $this->actingAs($user)->post('/categories', [
            'name' => $categoryName,
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_user_can_update_category(): void
    {
        $user = User::factory()->create();
        $beforeCategoryName = '飲み物';
        $afterCategoryName = '食べ物';
        $category = Category::factory()->create(['name' => $beforeCategoryName]);

        $response = $this->actingAs($user)->put(route('categories.update', $category), [
            'name' => $afterCategoryName,
        ]);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => $afterCategoryName]);
    }

    public function test_user_can_update_category_without_changing_name(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => '飲み物']);

        $response = $this->actingAs($user)->put(route('categories.update', $category), [
            'name' => '飲み物',
        ]);

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => '飲み物']);
    }

    public function test_user_can_delete_category(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => '食べ物']);

        $response = $this->actingAs($user)->delete(route('categories.destroy', $category));

        $response->assertRedirect(route('categories.index'));
        $this->assertModelMissing($category);
    }

    public function test_user_cannot_delete_category_with_products(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $response = $this->actingAs($user)->delete(route('categories.destroy', $category));

        $response->assertSessionHasErrors('category');
        $this->assertModelExists($category);
    }

    public function test_user_cannot_delete_category_with_only_soft_deleted_products(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id])->delete();

        $response = $this->actingAs($user)->delete(route('categories.destroy', $category));

        $response->assertSessionHasErrors('category');
        $this->assertModelExists($category);
    }

    public function test_user_cannot_update_category_to_existing_name(): void
    {
        $user = User::factory()->create();
        Category::factory()->create(['name' => '食べ物']);
        $category = Category::factory()->create(['name' => '飲み物']);

        $response = $this->actingAs($user)->put(route('categories.update', $category), [
            'name' => '食べ物',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => '飲み物']);
    }
}
