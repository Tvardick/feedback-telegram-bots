<?php

namespace App\Console\Commands;

use Database\Seeders\ProductionSeeder;
use Illuminate\Console\Command;

class SetupProduction extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:setup-production {--fresh : Clear all data before seeding}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup production environment with real data (groups, group states, etc.)';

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

        $this->info('Setting up production data...');
        
        $this->call('db:seed', [
            '--class' => ProductionSeeder::class
        ]);

        $this->info('Setting up buttons and descriptions...');
        $this->call('app:fill-database', [
            '--bot' => 'feedback'
        ]);

        $this->info('✅ Production setup completed successfully!');
        $this->info('');
        $this->info('Next steps:');
        $this->info('1. Update production group data in ProductionGroupSeeder');
        $this->info('2. Replace placeholder chat_id and invite_link with real values');
        $this->info('3. Test the bot functionality');
    }
}
