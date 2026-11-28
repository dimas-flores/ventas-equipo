<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearOperationalData extends Command
{
    protected $signature = 'app:clear-operational-data';

    protected $description = 'Elimina ventas, clientes, cajas, gastos, productos y registros de inventario';

    /** @var array<string, string> */
    private const TABLE_LABELS = [
        'sales' => 'Ventas',
        'customers' => 'Clientes',
        'cash_boxes' => 'Cajas',
        'cash_box_movements' => 'Movimientos y gastos',
        'products' => 'Productos',
        'product_batches' => 'Lotes',
        'inventory_counts' => 'Inventarios físicos',
        'inventory_count_items' => 'Detalles de inventario',
        'inventory_movements' => 'Movimientos de inventario',
    ];

    public function handle(): int
    {
        $counts = collect(self::TABLE_LABELS)
            ->mapWithKeys(fn (string $label, string $table) => [$table => DB::table($table)->count()]);

        if ($counts->sum() === 0) {
            $this->info('Los datos operativos ya están vacíos. No se realizó ningún cambio.');

            return self::SUCCESS;
        }

        $this->warn('Esta operación elimina definitivamente los datos operativos de la tienda.');
        $this->table(
            ['Datos', 'Registros'],
            $counts->map(fn (int $count, string $table) => [self::TABLE_LABELS[$table], $count])->values()->all(),
        );
        $this->line('Se conservarán usuarios, roles, configuración de la empresa y auditoría.');

        if (! $this->confirm('¿Deseas continuar con la limpieza?', false)) {
            $this->info('Operación cancelada.');

            return self::SUCCESS;
        }

        if ($this->ask('Escribe LIMPIAR para confirmar') !== 'LIMPIAR') {
            $this->error('La confirmación no coincide. No se eliminó información.');

            return self::FAILURE;
        }

        DB::transaction(function (): void {
            DB::table('cash_box_movements')->delete();
            DB::table('sale_details')->delete();
            DB::table('sales')->delete();
            DB::table('cash_boxes')->delete();
            DB::table('inventory_movements')->delete();
            DB::table('inventory_count_items')->delete();
            DB::table('inventory_counts')->delete();
            DB::table('product_batches')->delete();
            DB::table('products')->delete();
            DB::table('customers')->delete();
        });

        $this->newLine();
        $this->info('Datos operativos eliminados correctamente. La tienda quedó lista para comenzar desde cero.');

        return self::SUCCESS;
    }
}
