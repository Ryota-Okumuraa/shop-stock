<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Seeder;

class OwnerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = User::firstOrNew(['email' => config('shop.owner.email')]);

        // パスワードが変更された後に再度seederを入れ直しても、変更後のパスワードでログインするため
        if (! $owner->exists) {
            $owner->password = config('shop.owner.password');
            $owner->email_verified_at = now();
        }

        $owner->name = config('shop.owner.name');
        $owner->role = UserType::Owner;
        $owner->save();
    }
}
