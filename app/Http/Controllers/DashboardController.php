<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\Transfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    // Paleta fija (la del mockup) para asignar color a categorías por índice
    private array $palette = [
        '#4A2BE0',
        '#7C63FF',
        '#A796FF',
        '#F2618A',
        '#14A97B',
        '#E8B53D',
        '#3E9BD6',
        '#C98BE0',
        '#5CC9B8',
        '#E07A4A',
        '#D9D4EE',
    ];

    public function index(Request $request)
    {
        $userId = Auth::id();

        // ============================================================
        // BLOQUE 1: Filtro principal (tarjetas de arriba) — sin cambios
        // ============================================================
        // El formulario de gráficas reenvía period vacío (llega como null), así que
        // cualquier valor ausente o no válido cae en 'month'.
        $period = $request->input('period');
        if (! in_array($period, ['week', 'month', 'year'], true)) {
            $period = 'month';
        }

        // Cada filtro mueve solo sus tarjetas: el de año cambia las anuales y las
        // del periodo siguen en el mes actual; mes y semana no cambian las anuales.
        if ($period === 'year') {
            $summaryYear = (int) ($request->get('year') ?: Carbon::now()->year);
            [$startDate, $endDate] = [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];
        } else {
            $summaryYear = Carbon::now()->year;
            [$startDate, $endDate] = $this->getPeriodRange($period, $request);
        }

        $currentWeekValue  = Carbon::now()->format('o-\WW');
        $currentMonthValue = Carbon::now()->format('Y-m');
        $currentYearValue  = Carbon::now()->format('Y');

        $totalAccounts = Account::where('user_id', $userId)->count();
        $totalCategories = Category::where('user_id', $userId)->count();
        $totalPaymentMethods = PaymentMethod::where('user_id', $userId)->count();
        $totalTransactions = Transaction::where('user_id', $userId)->count();
        $totalTransfers = Transfer::where('user_id', $userId)->count();

        // Acumulado del año (no el histórico completo)
        $yearIncome = Transaction::where('user_id', $userId)->where('type', 'income')->whereYear('date', $summaryYear)->sum('amount');
        $yearExpense = Transaction::where('user_id', $userId)->where('type', 'expense')->whereYear('date', $summaryYear)->sum('amount');
        $yearBalance = $yearIncome - $yearExpense;

        $periodIncome = Transaction::where('user_id', $userId)
            ->where('type', 'income')
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('amount');

        $periodExpense = Transaction::where('user_id', $userId)
            ->where('type', 'expense')
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('amount');

        $netSavings = $periodIncome - $periodExpense;
        $activeAccounts = Account::where('user_id', $userId)->count();

        $latestTransactions = Transaction::with(['category', 'account'])
            ->where('user_id', $userId)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        // Cuentas activas con su saldo (mismo cálculo que en AccountController)
        $dashboardAccounts = Account::where('user_id', $userId)
            ->where('is_active', true)
            ->withSum(['transactions as income_sum' => function ($q) {
                $q->where('type', 'income');
            }], 'amount')
            ->withSum(['transactions as expense_sum' => function ($q) {
                $q->where('type', 'expense');
            }], 'amount')
            ->withSum('incomingTransfers as transfers_in_sum', 'amount')
            ->withSum('outgoingTransfers as transfers_out_sum', 'amount')
            ->orderBy('name')
            ->get();

        // Catálogos activos para el modal de crear transacción
        $accounts = Account::where('user_id', $userId)->where('is_active', true)->orderBy('name')->get();
        $categories = Category::where('user_id', $userId)->where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('user_id', $userId)->where('is_active', true)->orderBy('name')->get();

        // Textos del encabezado y de las tarjetas, en español
        $todayLabel = ucfirst(Carbon::now()->locale('es')->translatedFormat('l, j \d\e F \d\e Y'));
        $periodSuffix = $this->getPeriodSuffix($period, $startDate, $endDate);

        // ============================================================
        // BLOQUE 2: Selector Año/Mes — independiente, solo para gráficas
        // ============================================================
        $chartMode = $request->input('chart_mode') === 'month' ? 'month' : 'year';
        $chartYear = (int) $request->input('chart_year') ?: Carbon::now()->year;
        $chartMonth = (int) $request->input('chart_month');
        if ($chartMonth < 1 || $chartMonth > 12) {
            $chartMonth = Carbon::now()->month;
        }

        // Rango real que usan las gráficas 3 y 4 (categorías), según el modo
        if ($chartMode === 'month') {
            $chartRangeStart = Carbon::createFromDate($chartYear, $chartMonth, 1)->startOfMonth();
            $chartRangeEnd = $chartRangeStart->copy()->endOfMonth();
        } else {
            $chartRangeStart = Carbon::createFromDate($chartYear, 1, 1)->startOfYear();
            $chartRangeEnd = $chartRangeStart->copy()->endOfYear();
        }

        // Años disponibles para poblar el selector (basado en transacciones reales)
        $availableChartYears = Transaction::where('user_id', $userId)
            ->selectRaw('DISTINCT ' . $this->datePart('year') . ' as year')
            ->orderByDesc('year')
            ->pluck('year')
            ->toArray();

        if (empty($availableChartYears)) {
            $availableChartYears = [Carbon::now()->year];
        }

        // ---- Gráfica 1 y 2: Ingresos/Gastos por mes, 12 meses del $chartYear ----
        $incomeByMonthRaw = Transaction::selectRaw($this->datePart('month') . ' as month, SUM(amount) as total')
            ->where('user_id', $userId)
            ->where('type', 'income')
            ->whereYear('date', $chartYear)
            ->groupBy('month')
            ->pluck('total', 'month');

        $expenseByMonthRaw = Transaction::selectRaw($this->datePart('month') . ' as month, SUM(amount) as total')
            ->where('user_id', $userId)
            ->where('type', 'expense')
            ->whereYear('date', $chartYear)
            ->groupBy('month')
            ->pluck('total', 'month');

        $monthLabels = collect(range(1, 12))->map(
            fn($m) => ucfirst(rtrim(Carbon::create(null, $m, 1)->locale('es')->translatedFormat('M'), '.'))
        );

        $chartRangeLabel = $chartMode === 'month'
            ? ucfirst($chartRangeStart->copy()->locale('es')->translatedFormat('F \d\e Y'))
            : (string) $chartYear;

        $incomeByMonth = collect(range(1, 12))
            ->map(fn($m) => (float) ($incomeByMonthRaw[$m] ?? 0))
            ->toArray();

        $expenseByMonth = collect(range(1, 12))
            ->map(fn($m) => (float) ($expenseByMonthRaw[$m] ?? 0))
            ->toArray();

        // ---- Gráfica 3: Ingresos por categoría (dona + lista), según $chartMode ----
        $incomeByCategory = $this->getCategorySummary($userId, 'income', $chartRangeStart, $chartRangeEnd);

        // ---- Gráfica 4: Gastos por categoría (dona + lista), según $chartMode ----
        $expenseByCategory = $this->getCategorySummary($userId, 'expense', $chartRangeStart, $chartRangeEnd);

        // ---- Gráfica 5: Ingresos vs Gastos por año — fija, histórico completo ----
        $yearlyIncome = Transaction::selectRaw($this->datePart('year') . ' as year, SUM(amount) as total')
            ->where('user_id', $userId)
            ->where('type', 'income')
            ->groupBy('year')
            ->orderBy('year')
            ->pluck('total', 'year');

        $yearlyExpense = Transaction::selectRaw($this->datePart('year') . ' as year, SUM(amount) as total')
            ->where('user_id', $userId)
            ->where('type', 'expense')
            ->groupBy('year')
            ->orderBy('year')
            ->pluck('total', 'year');

        $allYears = collect($yearlyIncome->keys())
            ->merge($yearlyExpense->keys())
            ->unique()
            ->sort()
            ->values();

        $yearlyLabels = $allYears->toArray();
        $yearlyIncomeData = $allYears->map(fn($y) => (float) ($yearlyIncome[$y] ?? 0))->toArray();
        $yearlyExpenseData = $allYears->map(fn($y) => (float) ($yearlyExpense[$y] ?? 0))->toArray();

        return view('dashboard.index', compact(
            'totalAccounts',
            'totalCategories',
            'totalPaymentMethods',
            'totalTransactions',
            'totalTransfers',
            'summaryYear',
            'yearIncome',
            'yearExpense',
            'yearBalance',
            'periodIncome',
            'periodExpense',
            'netSavings',
            'activeAccounts',
            'latestTransactions',
            'dashboardAccounts',
            'accounts',
            'categories',
            'paymentMethods',
            'todayLabel',
            'periodSuffix',
            'chartRangeLabel',
            'period',
            'currentWeekValue',
            'currentMonthValue',
            'currentYearValue',
            'chartMode',
            'chartYear',
            'chartMonth',
            'availableChartYears',
            'monthLabels',
            'incomeByMonth',
            'expenseByMonth',
            'incomeByCategory',
            'expenseByCategory',
            'yearlyLabels',
            'yearlyIncomeData',
            'yearlyExpenseData'
        ));
    }

    /**
     * Resumen de una categoría (income o expense) en un rango de fechas,
     * con color asignado por índice y porcentaje del total, listo para
     * alimentar tanto la gráfica de dona como la lista debajo de ella.
     */
    private function getCategorySummary(int $userId, string $type, Carbon $start, Carbon $end): array
    {
        $rows = Transaction::join('categories', 'transactions.category_id', '=', 'categories.id')
            ->select('categories.id', 'categories.name', DB::raw('SUM(transactions.amount) as total'))
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', $type)
            ->whereBetween('transactions.date', [$start, $end])
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->get();

        $grandTotal = $rows->sum('total');

        return $rows->values()->map(function ($row, $index) use ($grandTotal) {
            return [
                'name' => $row->name,
                'total' => (float) $row->total,
                'percent' => $grandTotal > 0 ? round(($row->total / $grandTotal) * 100, 1) : 0,
                'color' => $this->palette[$index % count($this->palette)],
            ];
        })->toArray();
    }

    /**
     * Texto del periodo observado para los títulos de las tarjetas:
     * "de noviembre 2026" o "del 2 al 8 nov 2026".
     */
    private function getPeriodSuffix(string $period, Carbon $start, Carbon $end): string
    {
        $format = fn(Carbon $date, string $pattern) => str_replace(
            '.',
            '',
            $date->copy()->locale('es')->translatedFormat($pattern)
        );

        return match ($period) {
            'week' => match (true) {
                $start->year !== $end->year => 'del ' . $format($start, 'j M Y') . ' al ' . $format($end, 'j M Y'),
                $start->month !== $end->month => 'del ' . $format($start, 'j M') . ' al ' . $format($end, 'j M Y'),
                default => 'del ' . $start->day . ' al ' . $format($end, 'j M Y'),
            },
            default => 'de ' . $format($start, 'F Y'),
        };
    }

    /**
     * Expresión SQL para extraer el año o el mes de `date`.
     * MySQL usa YEAR()/MONTH(); SQLite (las pruebas) usa strftime.
     */
    private function datePart(string $part): string
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            $format = $part === 'year' ? '%Y' : '%m';
            return "CAST(strftime('{$format}', date) AS INTEGER)";
        }

        return $part === 'year' ? 'YEAR(date)' : 'MONTH(date)';
    }

    private function getPeriodRange(string $period, Request $request): array
    {
        switch ($period) {
            case 'week':
                $weekValue = $request->get('week');
                if ($weekValue && preg_match('/(\d{4})-W(\d{2})/', $weekValue, $matches)) {
                    $date = Carbon::now()->setISODate((int) $matches[1], (int) $matches[2]);
                } else {
                    $date = Carbon::now();
                }
                return [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()];

            case 'month':
            default:
                $monthValue = $request->get('month');
                if ($monthValue && preg_match('/(\d{4})-(\d{2})/', $monthValue, $matches)) {
                    $date = Carbon::createFromDate((int) $matches[1], (int) $matches[2], 1);
                } else {
                    $date = Carbon::now();
                }
                return [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()];
        }
    }
}
