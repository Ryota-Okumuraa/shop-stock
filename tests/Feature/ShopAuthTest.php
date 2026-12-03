<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\User;
use Database\Seeders\OwnerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_disabled(): void
    {
        $response = $this->get('/register');

        $response->assertNotFound();
    }

    public function test_owner_seeder_creates_owner(): void
    {
        config([
            'shop.owner.name' => '店長',
            'shop.owner.email' => 'owner@example.com',
            'shop.owner.password' => 'password',
        ]);

        $this->seed(OwnerSeeder::class);

        $owner = User::where('email', 'owner@example.com')->first();
        $this->assertNotNull($owner);
        $this->assertSame(UserType::Owner, $owner->role);
    }

    public function test_owner_seeder_does_not_create_duplicate(): void
    {
        config([
            'shop.owner.email' => 'owner@example.com',
            'shop.owner.password' => 'password',
        ]);

        $this->seed(OwnerSeeder::class);
        $this->seed(OwnerSeeder::class);

        $this->assertSame(1, User::where('email', 'owner@example.com')->count());
    }
}
