<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $movements = DB::table('cash_box_movements')
            ->where('status', 'posted')
            ->whereIn('concept', ['Compra de inventario', 'Compra de mercadería'])
            ->where('description', 'like', 'COMPRA-%')
            ->orderBy('id')
            ->get();

        foreach ($movements as $movement) {
            $cashBox = DB::table('cash_boxes')->where('id', $movement->cash_box_id)->first();

            if ($cashBox) {
                $totalExits = max(0, round((float) $cashBox->total_exits - (float) $movement->amount, 2));
                $values = ['total_exits' => $totalExits];

                if ($cashBox->status === 'closed') {
                    $values['closing_balance'] = round(
                        (float) $cashBox->opening_balance
                        + (float) $cashBox->total_entries
                        - $totalExits,
                        2
                    );
                }

                DB::table('cash_boxes')->where('id', $cashBox->id)->update($values);
            }

            DB::table('cash_box_movements')
                ->where('id', $movement->id)
                ->update(['status' => 'cancelled']);
        }
    }

    public function down(): void
    {
        // La separación entre compras de inventario y caja no debe revertir movimientos históricos.
    }
};
