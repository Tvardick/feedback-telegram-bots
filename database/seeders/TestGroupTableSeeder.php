<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class TestGroupTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Group::create([
            'chat_id' => '-1002255963270',
            'invite_link' => 'https://t.me/+fWo36BjvlwY2YWVi',
            'name' => 'Test_Feedback_Group',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
