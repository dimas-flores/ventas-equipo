<?php

namespace App\Http\Controllers;

use App\Models\CashBoxMovement;
use App\Models\CompanyProfile;
use App\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        abort_unless($request->user()->canAccessModule('reports'), 403);

        return view('reports.sales', $this->salesReportData($request));
    }

    public function salesPdf(Request $request)
    {
        abort_unless($request->user()->canAccessModule('reports'), 403);

        $report = $this->salesReportData($request);
        $report['business'] = CompanyProfile::query()->first();
        $report['businessLogoDataUri'] = null;

        if ($report['business']?->logo && Storage::disk('public')->exists($report['business']->logo)) {
            $mime = Storage::disk('public')->mimeType($report['business']->logo) ?: 'image/png';
            $contents = Storage::disk('public')->get($report['business']->logo);
            $report['businessLogoDataUri'] = 'data:'.$mime.';base64,'.base64_encode($contents);
        }

        return Pdf::loadView('reports.sales-pdf', $report)
            ->setPaper('a4', 'portrait')
            ->download(sprintf(
                'reporte-ventas-%s-al-%s.pdf',
                $report['from']->format('Ymd'),
                $report['to']->format('Ymd'),
            ));
    }

    private function salesReportData(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($data['from'] ?? today()->toDateString())->startOfDay();
        $to = Carbon::parse($data['to'] ?? $from->toDateString())->endOfDay();

        $salesQuery = Sale::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to]);
        $movementsQuery = CashBoxMovement::query()
            ->where('status', 'posted')
            ->whereBetween('created_at', [$from, $to]);
        $cancelledSalesQuery = Sale::query()
            ->where('status', 'cancelled')
            ->whereBetween('created_at', [$from, $to]);

        $validSales = (clone $salesQuery)
            ->with(['customer:id,name,document_id', 'user:id,name'])
            ->latest()
            ->get();

        $expenses = (clone $movementsQuery)
            ->where('type', 'exit')
            ->with('user:id,name')
            ->latest()
            ->get();

        $cancelledSales = (clone $cancelledSalesQuery)
            ->with(['customer:id,name,document_id', 'user:id,name', 'cancelledBy:id,name', 'cancellationRequestedBy:id,name'])
            ->latest('cancelled_at')
            ->get();

        $allSales = $validSales
            ->concat($cancelledSales)
            ->sortByDesc(fn (Sale $sale) => $sale->created_at?->timestamp ?? 0)
            ->values();

        $paymentSummary = collect([
            ['key' => 'cash', 'label' => 'Efectivo'],
            ['key' => 'yape', 'label' => 'Yape'],
            ['key' => 'plin', 'label' => 'Plin'],
        ])->map(function (array $method) use ($validSales, $cancelledSales) {
            $successful = $validSales->where('payment_method', $method['key']);
            $cancelled = $cancelledSales->where('payment_method', $method['key']);

            return (object) [
                'key' => $method['key'],
                'label' => $method['label'],
                'successful_count' => $successful->count(),
                'income_total' => (float) $successful->sum('total'),
                'cancelled_count' => $cancelled->count(),
                'cancelled_total' => (float) $cancelled->sum('total'),
            ];
        });

        $salesByStaff = $allSales
            ->groupBy('user_id')
            ->map(function ($staffSales) {
                $successful = $staffSales->where('status', 'completed');
                $cancelled = $staffSales->where('status', 'cancelled');

                return (object) [
                    'user' => $staffSales->first()->user,
                    'successful_count' => $successful->count(),
                    'cancelled_count' => $cancelled->count(),
                    'cash_count' => $successful->where('payment_method', 'cash')->count(),
                    'yape_count' => $successful->where('payment_method', 'yape')->count(),
                    'plin_count' => $successful->where('payment_method', 'plin')->count(),
                    'sales_total' => (float) $successful->sum('total'),
                ];
            })
            ->sortByDesc('sales_total')
            ->values();

        $reportDates = collect()
            ->concat($validSales->map(fn (Sale $sale) => $sale->created_at->toDateString())->all())
            ->concat($cancelledSales->map(fn (Sale $sale) => $sale->created_at->toDateString())->all())
            ->concat($expenses->map(fn (CashBoxMovement $expense) => $expense->created_at->toDateString())->all())
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $dailySummary = $reportDates->map(function (string $date) use ($validSales, $cancelledSales, $expenses) {
            $daySales = $validSales->filter(fn (Sale $sale) => $sale->created_at->toDateString() === $date);
            $dayCancelled = $cancelledSales->filter(fn (Sale $sale) => $sale->created_at->toDateString() === $date);
            $dayExpenses = $expenses->filter(fn (CashBoxMovement $expense) => $expense->created_at->toDateString() === $date);

            return (object) [
                'date' => Carbon::parse($date),
                'successful_count' => $daySales->count(),
                'income_total' => (float) $daySales->sum('total'),
                'expense_total' => (float) $dayExpenses->sum('amount'),
                'cancelled_count' => $dayCancelled->count(),
                'cancelled_total' => (float) $dayCancelled->sum('total'),
            ];
        });

        $salesTotal = (float) $validSales->sum('total');
        $expenseTotal = (float) $expenses->sum('amount');
        $cancelledSalesTotal = (float) $cancelledSales->sum('total');

        return [
            'from' => $from,
            'to' => $to,
            'salesCount' => $validSales->count(),
            'salesTotal' => $salesTotal,
            'cashTotal' => (float) $validSales->where('payment_method', 'cash')->sum('total'),
            'yapeTotal' => (float) $validSales->where('payment_method', 'yape')->sum('total'),
            'plinTotal' => (float) $validSales->where('payment_method', 'plin')->sum('total'),
            'cancelledSalesCount' => $cancelledSales->count(),
            'cancelledSalesTotal' => $cancelledSalesTotal,
            'registeredSalesCount' => $allSales->count(),
            'expenseTotal' => $expenseTotal,
            'salesByStaff' => $salesByStaff,
            'paymentSummary' => $paymentSummary,
            'dailySummary' => $dailySummary,
            'sales' => $allSales,
            'expenses' => $expenses,
        ];
    }
}
