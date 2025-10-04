<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class GroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create predefined support groups
        Group::factory()->mainSupport()->create();
        Group::factory()->technicalSupport()->create();
        Group::factory()->billingSupport()->create();

        // Create additional random groups
        Group::factory()->count(3)->create();
    }
}