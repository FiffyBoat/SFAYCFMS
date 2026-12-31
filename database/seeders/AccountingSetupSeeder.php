<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use Illuminate\Database\Seeder;

class AccountingSetupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => '1000', 'name' => 'Cash on Hand', 'account_type' => 'asset'],
            ['code' => '1010', 'name' => 'Mobile Money Clearing', 'account_type' => 'asset'],
            ['code' => '4000', 'name' => 'Dues Income', 'account_type' => 'income'],
            ['code' => '5000', 'name' => 'General Expenses', 'account_type' => 'expense'],
            ['code' => '5100', 'name' => 'Welfare Support', 'account_type' => 'expense'],
            ['code' => '4100', 'name' => 'Event Income', 'account_type' => 'income'],
            ['code' => '5200', 'name' => 'Event Costs', 'account_type' => 'expense'],
        ] as $account) {
            ChartOfAccount::query()->updateOrCreate(
                ['code' => $account['code']],
                $account + ['is_active' => true],
            );
        }
    }
}
