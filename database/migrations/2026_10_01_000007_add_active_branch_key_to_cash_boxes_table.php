<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MAIN_BRANCH_KEY = 'principal';

    public function up(): void
    {
        Schema::table('cash_boxes', function (Blueprint $table) {
            $table->string('active_branch_key')->nullable()->unique()->after('status');
        });

        $openCashBoxes = DB::table('cash_boxes')
            ->where('status', 'open')
            ->orderByDesc('opening_date')
            ->orderByDesc('id')
            ->get();

        $currentCashBox = $openCashBoxes->shift();

        if ($currentCashBox) {
            DB::table('cash_boxes')
                ->where('id', $currentCashBox->id)
                ->update(['active_branch_key' => self::MAIN_BRANCH_KEY]);
        }

        foreach ($openCashBoxes as $cashBox) {
            DB::table('cash_boxes')
                ->where('id', $cashBox->id)
                ->update([
                    'status' => 'closed',
                    'closing_date' => now(),
                    'closing_balance' => round(
                        (float) $cashBox->opening_balance
                        + (float) $cashBox->total_entries
                        - (float) $cashBox->total_exits,
                        2
                    ),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('cash_boxes', function (Blueprint $table) {
            $table->dropUnique(['active_branch_key']);
            $table->dropColumn('active_branch_key');
        });
    }
};
