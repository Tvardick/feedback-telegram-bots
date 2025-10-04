<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Base seeders needed in both environments
        $this->call([
            FirstUserSeed::class,
        ]);

        // Environment-specific seeders
        if (app()->environment('production')) {
            $this->call([
                ProductionGroupSeeder::class,
                ProductionGroupStateSeeder::class,
            ]);
        } else {
            $this->call([
                TestGroupTableSeeder::class,
                TestGroupStateTableSeeder::class,
                TestDataSeeder::class,
            ]);
        }
    }
}
