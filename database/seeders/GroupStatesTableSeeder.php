<?php

namespace Database\Seeders;

use App\Models\GroupState;
use App\Models\User;
use Illuminate\Database\Seeder;

class GroupStatesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $initGroupState = [
            [
                'id' => \Ramsey\Uuid\Uuid::uuid4()->toString(),
                'group_id' => 1,
                'user_id' => User::first()->id,
                'created_at' => now(),
                'updated_at' => now()->addHour(),
            ],
            [
                'id' => \Ramsey\Uuid\Uuid::uuid4()->toString(),
                'group_id' => 2,
                'user_id' => User::first()->id,
                'created_at' => now(),
                'updated_at' => now()->addHour(),
            ],
            [
                'id' => \Ramsey\Uuid\Uuid::uuid4()->toString(),
                'group_id' => 3,
                'user_id' => User::first()->id,
                'created_at' => now(),
                'updated_at' => now()->addHour(),
            ],
        ];
        foreach ($initGroupState as $groupState) {
            GroupState::updateOrCreate($groupState);
        }
    }
}
