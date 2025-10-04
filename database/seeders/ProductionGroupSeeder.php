<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class ProductionGroupSeeder extends Seeder
{
    /**
     * Seed real production groups.
     */
    public function run(): void
    {
        $groups = [
            [
                'id' => 1,
                'name' => 'Основна група підтримки',
                'chat_id' => '-1002255963270', // Замініть на реальний chat_id
                'invite_link' => 'https://t.me/+fWo36BjvlwY2YWVi', // Реальне посилання
            ],
        ];

        foreach ($groups as $groupData) {
            Group::updateOrCreate(
                ['id' => $groupData['id']],
                $groupData
            );
        }

        $this->command->info('Production groups seeded successfully.');
    }
}
