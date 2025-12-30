<?php
// database/seeders/DatabaseSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Transaction;
use App\Models\Budget;
use App\Models\FinancialGoal;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo user
        $user = User::create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create sample transactions for the last 3 months
        $categories = ['groceries', 'transport', 'rent', 'utilities', 'entertainment', 'food', 'shopping'];
        
        for ($i = 0; $i < 60; $i++) {
            Transaction::create([
                'user_id' => $user->id,
                'type' => rand(0, 3) > 0 ? 'expense' : 'income', // 75% expenses, 25% income
                'amount' => rand(500, 50000),
                'category' => $categories[array_rand($categories)],
                'description' => 'Sample transaction ' . ($i + 1),
                'transaction_date' => Carbon::now()->subDays(rand(0, 90)),
            ]);
        }

        // Add some income transactions
        for ($i = 0; $i < 3; $i++) {
            Transaction::create([
                'user_id' => $user->id,
                'type' => 'income',
                'amount' => rand(100000, 500000),
                'category' => 'salary',
                'description' => 'Monthly salary',
                'transaction_date' => Carbon::now()->subMonths($i)->startOfMonth(),
            ]);
        }

        // Create sample budgets
        foreach (['groceries', 'transport', 'entertainment', 'utilities'] as $category) {
            Budget::create([
                'user_id' => $user->id,
                'category' => $category,
                'amount' => rand(10000, 50000),
                'period' => 'monthly',
                'start_date' => Carbon::now()->startOfMonth(),
                'end_date' => Carbon::now()->endOfMonth(),
            ]);
        }

        // Create sample financial goals
        FinancialGoal::create([
            'user_id' => $user->id,
            'title' => 'Emergency Fund',
            'description' => 'Build a 6-month emergency fund',
            'target_amount' => 500000,
            'current_amount' => 150000,
            'target_date' => Carbon::now()->addMonths(12),
            'status' => 'active',
        ]);

        FinancialGoal::create([
            'user_id' => $user->id,
            'title' => 'Vacation to Dubai',
            'description' => 'Save for dream vacation',
            'target_amount' => 300000,
            'current_amount' => 80000,
            'target_date' => Carbon::now()->addMonths(6),
            'status' => 'active',
        ]);

        FinancialGoal::create([
            'user_id' => $user->id,
            'title' => 'New Laptop',
            'description' => 'Buy a new MacBook Pro',
            'target_amount' => 250000,
            'current_amount' => 250000,
            'target_date' => Carbon::now()->subDays(10),
            'status' => 'completed',
        ]);

        $this->command->info('Database seeded successfully!');
        $this->command->info('Demo User Credentials:');
        $this->command->info('Email: demo@example.com');
        $this->command->info('Password: password');
    }
}