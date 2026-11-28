<?php

namespace App\Http\Controllers;

use App\Models\CashBox;
use App\Models\CashBoxMovement;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CashBoxController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('viewAny', CashBox::class);

        $currentCashBox = CashBox::currentOpenQuery()
            ->with('user')
            ->latest('opening_date')
            ->first();

        $closedCashBoxes = CashBox::with('user')
            ->where('status', 'closed')
            ->orderBy('closing_date', 'desc')
            ->paginate(10);

        $balance = null;
        $movements = [];

        if ($currentCashBox) {
            $balance = $currentCashBox->calculateClosingBalance();
            $movements = $currentCashBox->movements()
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('cash-boxes.index', compact('currentCashBox', 'closedCashBoxes', 'balance', 'movements'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', CashBox::class);

        if (CashBox::hasCurrentOpen()) {
            return redirect()->route('cash-boxes.index')->with('warning', 'La sucursal ya tiene una caja abierta.');
        }

        return view('cash-boxes.partials.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', CashBox::class);

        $request->validate([
            'opening_balance' => 'required|numeric|min:0',
            'observations' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();

        try {
            DB::transaction(function () use ($request, $user): void {
                if (CashBox::currentOpenQuery()->lockForUpdate()->exists()) {
                    throw new \RuntimeException('La sucursal ya tiene una caja abierta.');
                }

                CashBox::create([
                    'user_id' => $user->id,
                    'opening_date' => Carbon::now(),
                    'opening_balance' => $request->input('opening_balance'),
                    'total_entries' => 0,
                    'total_exits' => 0,
                    'status' => 'open',
                    'active_branch_key' => CashBox::MAIN_BRANCH_KEY,
                    'observations' => $request->input('observations'),
                ]);
            });
        } catch (UniqueConstraintViolationException|\RuntimeException $exception) {
            return redirect()->route('cash-boxes.index')->with('error', 'La sucursal ya tiene una caja abierta.');
        }

        return redirect()->route('cash-boxes.index')->with('success', 'Caja de la sucursal abierta correctamente. Los vendedores ya pueden registrar ventas.');
    }

    /**
     * Display the specified resource.
     */
    public function show(CashBox $cashBox)
    {
        $this->authorize('view', $cashBox);

        $movements = $cashBox->movements()->orderBy('created_at', 'desc')->get();
        $balance = $cashBox->calculateClosingBalance();

        return view('cash-boxes.partials.show', compact('cashBox', 'movements', 'balance'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(CashBox $cashBox)
    {
        $this->authorize('update', $cashBox);

        if ($cashBox->status !== 'open') {
            return redirect()->route('cash-boxes.index')->with('error', 'Solo se pueden editar cajas abiertas.');
        }

        return view('cash-boxes.partials.edit', compact('cashBox'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CashBox $cashBox)
    {
        $this->authorize('update', $cashBox);

        $request->validate([
            'observations' => 'nullable|string|max:500',
        ]);

        $cashBox->update([
            'observations' => $request->input('observations'),
        ]);

        return redirect()->route('cash-boxes.index')->with('success', 'Caja actualizada correctamente.');
    }

    /**
     * Close the cash box.
     */
    public function close(Request $request, CashBox $cashBox)
    {
        $this->authorize('close', $cashBox);

        if ($cashBox->status !== 'open') {
            return redirect()->route('cash-boxes.index')->with('error', 'Esta caja ya está cerrada.');
        }

        $request->validate([
            'closing_observations' => 'nullable|string|max:500',
        ]);

        try {
            $closingBalance = DB::transaction(function () use ($cashBox, $request): float {
                $lockedCashBox = CashBox::lockForUpdate()->findOrFail($cashBox->id);

                if ($lockedCashBox->status !== 'open') {
                    throw new \RuntimeException('Esta caja ya está cerrada.');
                }

                $closingBalance = (float) $lockedCashBox->calculateClosingBalance();
                $lockedCashBox->update([
                    'closing_date' => Carbon::now(),
                    'closing_balance' => $closingBalance,
                    'status' => 'closed',
                    'active_branch_key' => null,
                    'observations' => $request->input('closing_observations'),
                ]);

                return $closingBalance;
            });
        } catch (\RuntimeException $exception) {
            return redirect()->route('cash-boxes.index')->with('error', $exception->getMessage());
        }

        return redirect()->route('cash-boxes.index')->with('success', 'Caja cerrada correctamente. Saldo final: S/. '.number_format($closingBalance, 2));
    }

    /**
     * Destroy the specified resource from storage.
     */
    public function destroy(CashBox $cashBox)
    {
        $this->authorize('delete', $cashBox);

        if ($cashBox->status === 'open') {
            return redirect()->route('cash-boxes.index')->with('error', 'No se puede eliminar una caja abierta.');
        }

        $cashBox->delete();

        return redirect()->route('cash-boxes.index')->with('success', 'Caja eliminada correctamente.');
    }

    /**
     * Register cash entry.
     */
    public function registerEntry(Request $request)
    {
        $this->authorize('create', CashBox::class);

        $user = Auth::user();
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'concept' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            $movement = DB::transaction(function () use ($data, $user) {
                $cashBox = CashBox::currentOpenQuery()
                    ->latest('opening_date')
                    ->lockForUpdate()
                    ->first();

                if (! $cashBox) {
                    throw new \RuntimeException('No hay una caja abierta.');
                }

                $movement = CashBoxMovement::create([
                    'cash_box_id' => $cashBox->id,
                    'user_id' => $user->id,
                    'type' => 'entry',
                    'amount' => $data['amount'],
                    'concept' => $data['concept'],
                    'description' => $data['description'] ?? null,
                ]);
                $cashBox->increment('total_entries', $data['amount']);

                return $movement;
            });
        } catch (\RuntimeException $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Entry recorded successfully',
            'movement' => $movement,
        ]);
    }

    /**
     * Register cash exit.
     */
    public function registerExit(Request $request)
    {
        $this->authorize('create', CashBox::class);

        $user = Auth::user();
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'concept' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            $movement = DB::transaction(function () use ($data, $user) {
                $cashBox = CashBox::currentOpenQuery()
                    ->latest('opening_date')
                    ->lockForUpdate()
                    ->first();

                if (! $cashBox) {
                    throw new \RuntimeException('No hay una caja abierta.');
                }

                if ((float) $cashBox->calculateClosingBalance() < (float) $data['amount']) {
                    throw new \RuntimeException('La caja no tiene saldo suficiente para registrar este gasto.');
                }

                $movement = CashBoxMovement::create([
                    'cash_box_id' => $cashBox->id,
                    'user_id' => $user->id,
                    'type' => 'exit',
                    'amount' => $data['amount'],
                    'concept' => $data['concept'],
                    'description' => $data['description'] ?? null,
                ]);
                $cashBox->increment('total_exits', $data['amount']);

                return $movement;
            });
        } catch (\RuntimeException $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Exit recorded successfully',
            'movement' => $movement,
        ]);
    }
}
