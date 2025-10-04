<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class GroupTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $initGroup = [
            [
                'invite_link' => 'https://t.me/+f1hf9K1QFaoxNzMy',
                'chat_id' => '-1002177443609',
                'name' => 'Dominet_chat_1',
                'created_at' => now(),
                'updated_at' => now()->addHour(),
            ],
            [
                'invite_link' => 'https://t.me/+R4PybqgNDbIyNmYy',
                'chat_id' => '-1002154240198',
                'name' => 'Dominet_chat_2',
                'created_at' => now(),
                'updated_at' => now()->addHour(),
            ],
            [
                'invite_link' => 'https://t.me/+n5zqMR3rGUg4YWEy',
                'chat_id' => '-1002244915488',
                'name' => 'Dominet_chat_3',
                'created_at' => now(),
                'updated_at' => now()->addHour(),
            ],
        ];
        foreach ($initGroup as $group) {
            Group::updateOrCreate($group);
        }
    }
}
