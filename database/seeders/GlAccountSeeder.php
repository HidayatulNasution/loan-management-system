<?php

namespace Database\Seeders;

use App\Models\GlAccount;
use Illuminate\Database\Seeder;

class GlAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all organization IDs from users table
        $organizationIds = \App\Models\User::distinct()
            ->whereNotNull('organization_id')
            ->pluck('organization_id')
            ->toArray();

        // If no organizations found, use default
        if (empty($organizationIds)) {
            $organizationIds = [1];
        }

        $accounts = [
            // ASSETS (1000-1999)
            [
                'code' => '1000',
                'name' => 'Cash',
                'type' => 'Asset',
                'category' => 'Current Assets',
                'description' => 'Cash on hand and in bank accounts',
            ],
            [
                'code' => '1100',
                'name' => 'Loan Receivable',
                'type' => 'Asset',
                'category' => 'Current Assets',
                'description' => 'Principal amount of loans outstanding',
            ],
            [
                'code' => '1110',
                'name' => 'Interest Receivable',
                'type' => 'Asset',
                'category' => 'Current Assets',
                'description' => 'Accrued interest not yet collected',
            ],
            [
                'code' => '1200',
                'name' => 'Allowance for Doubtful Accounts',
                'type' => 'Asset',
                'category' => 'Current Assets',
                'description' => 'Contra-asset account for estimated uncollectible loans',
            ],

            // LIABILITIES (2000-2999)
            [
                'code' => '2000',
                'name' => 'Borrower Deposits',
                'type' => 'Liability',
                'category' => 'Current Liabilities',
                'description' => 'Deposits held from borrowers',
            ],
            [
                'code' => '2100',
                'name' => 'Service Fee Payable',
                'type' => 'Liability',
                'category' => 'Current Liabilities',
                'description' => 'Service fees collected but not yet recognized',
            ],
            [
                'code' => '2200',
                'name' => 'Unearned Interest Income',
                'type' => 'Liability',
                'category' => 'Current Liabilities',
                'description' => 'Interest collected in advance',
            ],

            // EQUITY (3000-3999)
            [
                'code' => '3000',
                'name' => 'Retained Earnings',
                'type' => 'Equity',
                'category' => 'Equity',
                'description' => 'Accumulated profits/losses',
            ],
            [
                'code' => '3100',
                'name' => 'Owner\'s Capital',
                'type' => 'Equity',
                'category' => 'Equity',
                'description' => 'Owner\'s investment in the business',
            ],

            // REVENUE (4000-4999)
            [
                'code' => '4000',
                'name' => 'Interest Income',
                'type' => 'Revenue',
                'category' => 'Operating Revenue',
                'description' => 'Interest earned from loans',
            ],
            [
                'code' => '4100',
                'name' => 'Service Fee Income',
                'type' => 'Revenue',
                'category' => 'Operating Revenue',
                'description' => 'Fees charged for loan processing and services',
            ],
            [
                'code' => '4200',
                'name' => 'Late Payment Fee Income',
                'type' => 'Revenue',
                'category' => 'Operating Revenue',
                'description' => 'Penalties for late loan payments',
            ],

            // EXPENSES (5000-5999)
            [
                'code' => '5000',
                'name' => 'Operating Expenses',
                'type' => 'Expense',
                'category' => 'Operating Expenses',
                'description' => 'General business operating costs',
            ],
            [
                'code' => '5100',
                'name' => 'Bad Debt Expense',
                'type' => 'Expense',
                'category' => 'Operating Expenses',
                'description' => 'Losses from uncollectible loans',
            ],
            [
                'code' => '5200',
                'name' => 'Salary Expense',
                'type' => 'Expense',
                'category' => 'Operating Expenses',
                'description' => 'Employee salaries and wages',
            ],
            [
                'code' => '5300',
                'name' => 'Interest Expense',
                'type' => 'Expense',
                'category' => 'Operating Expenses',
                'description' => 'Interest paid on borrowed funds',
            ],
        ];

        foreach ($organizationIds as $organizationId) {
            foreach ($accounts as $account) {
                GlAccount::firstOrCreate(
                    [
                        'code' => $account['code'],
                        'organization_id' => $organizationId,
                    ],
                    [
                        'name' => $account['name'],
                        'type' => $account['type'],
                        'category' => $account['category'],
                        'description' => $account['description'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
