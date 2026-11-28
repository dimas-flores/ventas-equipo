<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\CashBox;
use App\Models\CashBoxMovement;
use App\Models\User;
use Carbon\Carbon;

class CashBoxSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();

        if (!$user) {
            $this->command->warn('No users found. Please run UserFactory first.');
            return;
        }

        // Create closed cash box example (from previous day)
        $closedCashBox = CashBox::create([
            'user_id' => $user->id,
            'opening_date' => Carbon::now()->subDay()->toDateString(),
            'closing_date' => Carbon::now()->subDay()->toDateString(),
            'opening_balance' => 1000.00,
            'total_entries' => 5500.00,
            'total_exits' => 1200.00,
            'closing_balance' => 5300.00,
            'status' => 'closed',
            'observations' => 'Test closed cash box',
        ]);

        // Create movements for closed cash box
        CashBoxMovement::create([
            'cash_box_id' => $closedCashBox->id,
            'user_id' => $user->id,
            'type' => 'entry',
            'amount' => 2500.00,
            'concept' => 'Sale',
            'description' => 'Sales from previous day',
        ]);

        CashBoxMovement::create([
            'cash_box_id' => $closedCashBox->id,
            'user_id' => $user->id,
            'type' => 'entry',
            'amount' => 3000.00,
            'concept' => 'Client Payment',
            'description' => 'Payment from client Juan',
        ]);

        CashBoxMovement::create([
            'cash_box_id' => $closedCashBox->id,
            'user_id' => $user->id,
            'type' => 'exit',
            'amount' => 800.00,
            'concept' => 'Operating expense',
            'description' => 'Vehicle fuel',
        ]);

        CashBoxMovement::create([
            'cash_box_id' => $closedCashBox->id,
            'user_id' => $user->id,
            'type' => 'exit',
            'amount' => 400.00,
            'concept' => 'Maintenance',
            'description' => 'Equipment repair',
        ]);

        // Create open current cash box
        $openCashBox = CashBox::create([
            'user_id' => $user->id,
            'opening_date' => Carbon::now()->toDateString(),
            'opening_balance' => 5300.00,
            'total_entries' => 1200.00,
            'total_exits' => 150.00,
            'status' => 'open',
            'observations' => 'Cash box open for current day',
        ]);

        // Create movements for open cash box
        CashBoxMovement::create([
            'cash_box_id' => $openCashBox->id,
            'user_id' => $user->id,
            'type' => 'entry',
            'amount' => 800.00,
            'concept' => 'Sale',
            'description' => 'Counter sale',
        ]);

        CashBoxMovement::create([
            'cash_box_id' => $openCashBox->id,
            'user_id' => $user->id,
            'type' => 'entry',
            'amount' => 400.00,
            'concept' => 'Payment',
            'description' => 'Payment from client Maria',
        ]);

        CashBoxMovement::create([
            'cash_box_id' => $openCashBox->id,
            'user_id' => $user->id,
            'type' => 'exit',
            'amount' => 150.00,
            'concept' => 'Coffee and supplies',
            'description' => 'Office supplies',
        ]);

        $this->command->info('CashBox seeder executed successfully.');
    }
}
