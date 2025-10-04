<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

class SetupTesting extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:setup-testing {--fresh : Clear all data before seeding}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup testing environment with test data and factories';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('fresh')) {
            if ($this->confirm('This will clear ALL existing data. Are you sure?')) {
                $this->info('Refreshing database...');
                $this->call('migrate:fresh');
            } else {
                $this->info('Cancelled.');
                return;
            }
        }

        $this->info('Setting up testing data...');
        
        $this->call('db:seed', [
            '--class' => DatabaseSeeder::class
        ]);

        $this->info('Setting up buttons and descriptions...');
        $this->call('app:fill-database', [
            '--bot' => 'feedback'
        ]);

        $this->info('✅ Testing setup completed successfully!');
        $this->info('');
        $this->info('Available test data:');
        $this->info('- Test users with different roles');
        $this->info('- Test groups and group states');
        $this->info('- Sample chat history');
        $this->info('- Button configurations');
    }
}
