<?php

namespace App\Http\Controllers;

use App\Models\CashBox;
use App\Models\CashBoxMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExpenseController extends Controller
{
    private const CATEGORIES = [
        'Servicios',
        'Transporte',
        'Mantenimiento',
        'Otros',
    ];

    public function index(Request $request)
    {
        $expenses = CashBoxMovement::query()
            ->with(['cashBox', 'user'])
            ->where('type', 'exit')
            ->where('status', 'posted')
            ->when(! $request->user()->isAdministrator(), function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($query) use ($search) {
                    $query->where('concept', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('expenses.index', compact('expenses'));
    }

    public function create(Request $request)
    {
        $cashBox = CashBox::currentOpenQuery()
            ->latest('opening_date')
            ->first();

        return view('expenses.create', [
            'cashBox' => $cashBox,
            'categories' => self::CATEGORIES,
            'availableBalance' => $cashBox?->calculateClosingBalance(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'concept' => ['required', 'string', 'max:100', 'in:'.implode(',', self::CATEGORIES)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($request, $data) {
                $cashBox = CashBox::currentOpenQuery()
                    ->latest('opening_date')
                    ->lockForUpdate()
                    ->first();

                if (! $cashBox) {
                    throw new RuntimeException('La caja de la sucursal está cerrada. Un administrador debe abrirla antes de registrar gastos.');
                }

                if ((float) $cashBox->calculateClosingBalance() < (float) $data['amount']) {
                    throw new RuntimeException('La caja no tiene saldo suficiente para registrar este gasto.');
                }

                CashBoxMovement::create([
                    'cash_box_id' => $cashBox->id,
                    'user_id' => $request->user()->id,
                    'type' => 'exit',
                    'amount' => $data['amount'],
                    'concept' => $data['concept'],
                    'description' => $data['description'] ?? null,
                ]);

                $cashBox->increment('total_exits', $data['amount']);
            });
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('expenses.index')->with('success', 'Gasto registrado correctamente.');
    }
}
