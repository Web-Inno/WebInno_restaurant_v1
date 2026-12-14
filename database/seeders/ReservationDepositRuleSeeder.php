<?php

namespace Database\Seeders;

use App\Models\ReservationDepositRule;
use Illuminate\Database\Seeder;

class ReservationDepositRuleSeeder extends Seeder
{
    public function run(): void
    {
        if (ReservationDepositRule::query()->exists()) {
            return;
        }

        $rules = [
            [
                'label' => 'Small Party (30m–2h)',
                'min_party_size' => 1,
                'max_party_size' => 4,
                'min_duration_minutes' => 30,
                'max_duration_minutes' => 120,
                'deposit_amount' => 10000,
                'is_active' => true,
            ],
            [
                'label' => 'Small Party Extended (2h–6h)',
                'min_party_size' => 1,
                'max_party_size' => 4,
                'min_duration_minutes' => 121,
                'max_duration_minutes' => 360,
                'deposit_amount' => 20000,
                'is_active' => true,
            ],
            [
                'label' => 'Large Party (30m–2h)',
                'min_party_size' => 5,
                'max_party_size' => 12,
                'min_duration_minutes' => 30,
                'max_duration_minutes' => 120,
                'deposit_amount' => 20000,
                'is_active' => true,
            ],
            [
                'label' => 'Large Party Extended (2h–6h)',
                'min_party_size' => 5,
                'max_party_size' => 12,
                'min_duration_minutes' => 121,
                'max_duration_minutes' => 360,
                'deposit_amount' => 35000,
                'is_active' => true,
            ],
        ];

        foreach ($rules as $rule) {
            ReservationDepositRule::create($rule);
        }
    }
}
