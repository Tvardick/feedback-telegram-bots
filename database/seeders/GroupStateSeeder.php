<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use Illuminate\Database\Seeder;

class GroupStateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groups = Group::all();
        $supportUsers = User::where('role', 'support')->where('has_access', true)->get();

        dump($groups);
        dump($supportUsers);
        foreach ($groups as $group) {
            // 70% chance group is free, 30% chance it's busy
            if (fake()->boolean(70)) {
                // Create free group state
                GroupState::factory()->free()->forGroup($group)->create();
            } else {
                // Create busy group state with random support user
                $randomUser = $supportUsers->random();
                GroupState::factory()->busyWithUser($randomUser)->forGroup($group)->create();
            }
        }
    }
}
