<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        User::factory()->admin()->create([
            'username' => 'admin',
            'telegram_chat_id' => '123456789',
        ]);

        // Create support users
        User::factory()->support()->count(5)->create();
        
        // Create some blocked support users
        User::factory()->support()->blocked()->count(2)->create();

        // Create customer users with accounts
        User::factory()->customer()->withAccount()->count(20)->create();

        // Create customer users without accounts
        User::factory()->customer()->withoutAccount()->count(10)->create();

        // Create some blocked customers
        User::factory()->customer()->blocked()->count(3)->create();
    }
}