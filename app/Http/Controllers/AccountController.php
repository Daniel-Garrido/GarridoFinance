<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    // Cuentas por página en el listado
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        // Cuentas del usuario autenticado con los cálculos de saldo, filtradas y paginadas
        $accounts = Account::where('user_id', Auth::id())
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
            })
            ->ordered()
            ->withSum(['transactions as income_sum' => function ($q) {
                $q->where('type', 'income');
            }], 'amount')
            ->withSum(['transactions as expense_sum' => function ($q) {
                $q->where('type', 'expense');
            }], 'amount')
            ->withSum('incomingTransfers as transfers_in_sum', 'amount')
            ->withSum('outgoingTransfers as transfers_out_sum', 'amount')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // Si la página pedida ya no existe (por ejemplo, tras eliminar), ir a la última
        if ($accounts->isEmpty() && $accounts->currentPage() > 1) {
            return redirect($accounts->url($accounts->lastPage()));
        }

        // Saldo total: suma del dinero de todas las cuentas (no depende del buscador ni de la página).
        // Las transferencias solo mueven dinero entre cuentas del usuario y se cancelan,
        // así que la suma de los saldos es saldos iniciales + ingresos − gastos.
        $totalBalance = (float) Transaction::where('user_id', Auth::id())
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) AS total")
            ->first()
            ->total
            + (float) Account::where('user_id', Auth::id())->sum('opening_balance');

        return view('accounts.index', compact('accounts', 'search', 'totalBalance'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $validated['user_id'] = Auth::id();

        Account::create($validated);

        return redirect()->route('accounts.index')
            ->with('success', 'Cuenta creada correctamente');
    }

    public function update(Request $request, Account $account)
    {
        Gate::authorize('update', $account);

        $validated = $this->validated($request, $account);

        $account->update($validated);

        // back() conserva la página y la búsqueda en las que estaba el usuario
        return redirect()->back()
            ->with('success', 'Cuenta actualizada correctamente');
    }

    public function destroy(Account $account)
    {
        Gate::authorize('delete', $account);

        // Borrarla dejaría huérfanos sus movimientos (la base de datos lo impide)
        if ($account->transactions()->exists()
            || $account->outgoingTransfers()->exists()
            || $account->incomingTransfers()->exists()) {
            return redirect()->back()
                ->with('error', 'Esta cuenta tiene movimientos, así que no se puede eliminar. Desactívala para ocultarla sin perder tu historial.');
        }

        $account->delete();

        return redirect()->back()
            ->with('success', 'Cuenta eliminada correctamente');
    }

    /**
     * Validación compartida por crear y editar.
     * El usuario escribe el saldo que debe tener la cuenta; aquí se convierte en
     * opening_balance, de modo que saldo inicial + movimientos dé ese monto.
     */
    private function validated(Request $request, ?Account $account = null): array
    {
        $rangeMessage = 'El saldo debe estar entre -9,999,999,999.99 y 9,999,999,999.99.';

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'balance' => 'nullable|numeric|between:-9999999999.99,9999999999.99',
            'is_active' => 'required|boolean',
        ], [
            'balance.numeric' => 'El saldo debe ser un número.',
            'balance.between' => $rangeMessage,
        ]);

        $balance = $validated['balance'] ?? null;
        unset($validated['balance']);

        // Vacío, o igual al que mostraba el formulario: el usuario no cambió el saldo.
        // Así, guardar solo el nombre no pisa movimientos registrados mientras tanto.
        $shown = $request->input('_balance_shown');
        if ($balance === null || ($account && is_numeric($shown) && (float) $shown === (float) $balance)) {
            return $validated;
        }

        $movements = $account ? $account->currentBalance() - (float) $account->opening_balance : 0;
        $opening = round((float) $balance - $movements, 2);

        // El resultado también debe caber en decimal(12,2)
        if (abs($opening) > 9999999999.99) {
            throw ValidationException::withMessages(['balance' => $rangeMessage]);
        }

        $validated['opening_balance'] = $opening;

        return $validated;
    }
}
