<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\Transfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    // Transacciones por página en el listado
    private const PER_PAGE = 20;

    public function index(Request $request)
    {
        $userId = Auth::id();

        $query = Transaction::where('user_id', $userId);

        // filtro por tipo
        if (in_array($request->type, ['income', 'expense'], true)) {
            $query->where('type', $request->type);
        }

        // filtro por categoría
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // filtro por periodo (scope compartido con transferencias)
        $query->inPeriod($request);

        // búsqueda por descripción o nombre de la cuenta
        $search = trim((string) $request->get('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', '%' . $search . '%')
                    ->orWhereHas('account', function ($a) use ($search) {
                        $a->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Las transferencias no tienen tipo ni categoría: con esos filtros no se muestran
        $withTransfers = ! in_array($request->type, ['income', 'expense'], true) && ! $request->filled('category_id');

        $movements = $this->paginateMovements(
            $query,
            $withTransfers ? Transfer::where('user_id', $userId)->inPeriod($request)->search($search) : null
        );

        // Si la página pedida ya no existe (por ejemplo, tras eliminar), ir a la última
        if ($movements->isEmpty() && $movements->currentPage() > 1) {
            return redirect($movements->url($movements->lastPage()));
        }
        // Catálogos del usuario para los filtros y los modales (incluye inactivos para poder editar)
        $accounts = Account::where('user_id', $userId)->ordered()->get();
        $categories = Category::where('user_id', $userId)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('user_id', $userId)->orderBy('name')->get();

        return view('transactions.index', compact('movements', 'accounts', 'categories', 'paymentMethods', 'search'));
    }

    /**
     * Página de transacciones y transferencias mezcladas, de la más reciente a la más antigua.
     * La base ordena y pagina solo los ids; después se cargan los modelos de esa página.
     */
    private function paginateMovements(Builder $transactions, ?Builder $transfers): LengthAwarePaginator
    {
        $union = $transactions->select('id', 'date', 'created_at')->selectRaw("'transaction' AS kind")->toBase();

        if ($transfers) {
            $union->unionAll($transfers->select('id', 'date', 'created_at')->selectRaw("'transfer' AS kind")->toBase());
        }

        $page = DB::query()->fromSub($union, 'movements')
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->orderBy('kind')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $ids = $page->getCollection()->groupBy('kind')->map->pluck('id');
        $models = [
            'transaction' => Transaction::with(['account', 'category', 'paymentMethod'])->findMany($ids->get('transaction', []))->keyBy('id'),
            'transfer' => Transfer::with(['fromAccount', 'toAccount'])->findMany($ids->get('transfer', []))->keyBy('id'),
        ];

        return $page->through(fn($row) => $models[$row->kind][$row->id]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules($request), $this->messages());

        Transaction::create([
            'user_id' => Auth::id(),
            'date' => $validated['date'],
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'account_id' => $validated['account_id'],
            'category_id' => $validated['category_id'],
            'payment_method_id' => $validated['payment_method_id'],
            'description' => $validated['description'] ?? null,
            'is_historical' => $validated['is_historical'],
        ]);

        // back() regresa a la vista desde la que se creó (dashboard o listado), con sus filtros
        return redirect()
            ->back()
            ->with('success', 'Transacción creada correctamente.');
    }

    public function update(Request $request, Transaction $transaction)
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validate($this->rules($request), $this->messages());

        $transaction->update([
            'date' => $validated['date'],
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'account_id' => $validated['account_id'],
            'category_id' => $validated['category_id'],
            'payment_method_id' => $validated['payment_method_id'],
            'description' => $validated['description'] ?? null,
            'is_historical' => $validated['is_historical'],
        ]);

        // back() conserva la página, los filtros y la búsqueda en los que estaba el usuario
        return redirect()
            ->back()
            ->with('success', 'Transacción actualizada correctamente.');
    }

    public function destroy(Transaction $transaction)
    {
        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return redirect()
            ->back()
            ->with('success', 'Transacción eliminada correctamente.');
    }

    // Reglas compartidas por crear y editar: los catálogos deben ser del usuario
    // y la categoría debe ser del mismo tipo que la transacción
    private function rules(Request $request): array
    {
        $userId = Auth::id();

        return [
            'date' => 'required|date',
            'type' => 'required|in:income,expense',
            // La columna es decimal(12,2): más de esto daría error 500 al guardar
            'amount' => 'required|numeric|min:0.01|max:9999999999.99',
            'account_id' => ['required', Rule::exists('accounts', 'id')->where('user_id', $userId)],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where('user_id', $userId)->where('type', $request->type),
            ],
            'payment_method_id' => ['required', Rule::exists('payment_methods', 'id')->where('user_id', $userId)],
            'description' => 'nullable|string|max:255',
            'is_historical' => 'required|boolean',
        ];
    }

    private function messages(): array
    {
        return [
            'category_id.exists' => 'La categoría no corresponde al tipo de transacción.',
            'amount.max' => 'El monto no puede ser mayor a 9,999,999,999.99.',
        ];
    }
}
