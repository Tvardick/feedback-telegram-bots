<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestGroupStateTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        GroupState::create([
            'group_id' => Group::first()->id,
            'user_id' => User::first()->id,
            'state' => 'free',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
