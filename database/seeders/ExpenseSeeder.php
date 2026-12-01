<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Made-up expenses for testing the Finance Report.
 */
class ExpenseSeeder extends Seeder
{
    /** [days ago, category, description, amount] */
    private const EXPENSES = [
        [30, 'Rent', 'Monthly space rent', '8000.00'],
        [28, 'Internet and Communication', 'Monthly internet bill', '1699.00'],
        [25, 'Utilities', 'Electricity bill', '4850.00'],
        [24, 'Utilities', 'Water bill', '1920.00'],
        [21, 'Permits and Licenses', 'Permit renewal fee', '1500.00'],
        [15, 'Salaries and Wages', 'Staff salaries (first half)', '9000.00'],
        [12, 'Maintenance and Repairs', 'Washing machine cleaning', '850.00'],
        [9, 'Transportation', 'Delivery fare for supplies', '250.00'],
        [6, 'Marketing', 'Printed menu flyers', '600.00'],
        [4, 'Miscellaneous', 'Drinking water refill', '120.00'],
        [2, 'Transportation', 'Fare to buy supplies', '180.00'],
        [1, 'Maintenance and Repairs', 'Faucet repair', '350.00'],
        [0, 'Miscellaneous', 'Cleaning rags', '95.00'],
    ];

    public function run(): void
    {
        if (Expense::exists()) {
            $this->command?->warn('Sample expenses skipped: expenses already exist.');

            return;
        }

        $owner = PurchaseSeeder::owner();

        foreach (self::EXPENSES as [$daysAgo, $categoryName, $description, $amount]) {
            $category = ExpenseCategory::where('category_name', $categoryName)->firstOrFail();

            // Today's expense is dated just after midnight so it is never in the future.
            Expense::create([
                'expense_category_id' => $category->expense_category_id,
                'recorded_by' => $owner->id,
                'expense_description' => 'Sample: ' . $description,
                'amount' => $amount,
                'expense_date' => Carbon::today()->subDays($daysAgo)->setTime($daysAgo === 0 ? 0 : 9, 0),
            ]);
        }
    }
}
