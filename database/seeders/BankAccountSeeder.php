<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BankAccountSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('bank_accounts')->insert([
            [
                'bank_name' => 'BBVA',
                'account_holder' => 'NLY Boutique',
                'account_number' => '1234567890',
                'clabe' => '012345678901234567',
                'card_number' => '4152313467891234',
                'is_default' => true,
                'status' => true,
                'created_by' => 'System',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'bank_name' => 'Santander',
                'account_holder' => 'NLY Boutique',
                'account_number' => '0987654321',
                'clabe' => '098765432109876543',
                'card_number' => '5579089012345678',
                'is_default' => false,
                'status' => true,
                'created_by' => 'System',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'bank_name' => 'Banorte',
                'account_holder' => 'NLY Boutique',
                'account_number' => '5432109876',
                'clabe' => '987654321098765432',
                'card_number' => '4913123456789012',
                'is_default' => false,
                'status' => true,
                'created_by' => 'System',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }
}
