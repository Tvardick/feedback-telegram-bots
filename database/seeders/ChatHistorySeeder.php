<?php

namespace Database\Seeders;

use App\Enums\ChatHistoryState;
use App\Models\ChatHistory;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChatHistorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = User::where('role', 'customer')->get();
        $groups = Group::all();

        // Create active chats for some customers
        $activeCustomers = $customers->random(min(5, $customers->count()));
        foreach ($activeCustomers as $customer) {
            ChatHistory::factory()
                ->active()
                ->forUser($customer)
                ->forGroup($groups->random())
                ->recentlyCreated()
                ->create();
        }

        // Create pending chats
        $pendingCustomers = $customers->diff($activeCustomers)->random(min(3, $customers->count() - $activeCustomers->count()));
        foreach ($pendingCustomers as $customer) {
            ChatHistory::factory()
                ->pending()
                ->forUser($customer)
                ->forGroup($groups->random())
                ->create();
        }

        // Create closed chats for all customers (historical data)
        foreach ($customers as $customer) {
            $chatCount = fake()->numberBetween(1, 8); // Each customer has 1-8 historical chats
            
            ChatHistory::factory()
                ->closed()
                ->forUser($customer)
                ->count($chatCount)
                ->create()
                ->each(function ($chatHistory) use ($groups) {
                    $chatHistory->update(['group_id' => $groups->random()->id]);
                });
        }

        // Create some long-running chats
        ChatHistory::factory()
            ->active()
            ->longRunning()
            ->count(2)
            ->create()
            ->each(function ($chatHistory) use ($customers, $groups) {
                $chatHistory->update([
                    'user_id' => $customers->random()->id,
                    'group_id' => $groups->random()->id,
                ]);
            });
    }
}