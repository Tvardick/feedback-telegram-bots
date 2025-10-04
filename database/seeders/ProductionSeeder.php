<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    /**
     * Seed the production database with real data.
     */
    public function run(): void
    {
        $this->call([
            // Essential data only
            FirstUserSeed::class,
            ProductionGroupSeeder::class,
            ProductionGroupStateSeeder::class,
        ]);
    }
}