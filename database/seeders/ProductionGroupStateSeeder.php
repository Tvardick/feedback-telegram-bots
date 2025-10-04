<?php

namespace Database\Seeders;

use App\Enums\GroupStatus;
use App\Models\GroupState;
use Illuminate\Database\Seeder;

class ProductionGroupStateSeeder extends Seeder
{
    /**
     * Seed real production group states.
     */
    public function run(): void
    {
        $groupStates = [
            [
                'id' => 1,
                'group_id' => 1,
                'state' => GroupStatus::FREE,
                'user_id' => null,
            ],
        ];

        foreach ($groupStates as $stateData) {
            GroupState::updateOrCreate(
                ['id' => $stateData['id']],
                $stateData
            );
        }

        $this->command->info('Production group states seeded successfully.');
    }
}
