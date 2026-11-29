<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PaymentMethodController extends Controller
{
    // Métodos de pago por página en el listado
    private const PER_PAGE = 10;

    public function index()
    {
        // Métodos de pago del usuario autenticado, paginados
        $paymentMethods = PaymentMethod::where('user_id', Auth::id())
            ->orderBy('id', 'desc')
            ->paginate(self::PER_PAGE);

        // Si la página pedida ya no existe (por ejemplo, tras eliminar), ir a la última
        if ($paymentMethods->isEmpty() && $paymentMethods->currentPage() > 1) {
            return redirect($paymentMethods->url($paymentMethods->lastPage()));
        }

        return view('payment-methods.index', compact('paymentMethods'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'is_active' => 'required|boolean',
        ]);

        PaymentMethod::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'is_active' => $validated['is_active'],
        ]);

        return redirect()->route('payment-methods.index')
            ->with('success', 'Método de pago creado correctamente');
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        Gate::authorize('update', $paymentMethod);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'is_active' => 'required|boolean',
        ]);

        $paymentMethod->update($validated);

        // back() conserva la página en la que estaba el usuario
        return redirect()->back()
            ->with('success', 'Método de pago actualizado correctamente');
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        Gate::authorize('delete', $paymentMethod);

        // Borrarlo dejaría huérfanas sus transacciones (la base de datos lo impide)
        if ($paymentMethod->transactions()->exists()) {
            return redirect()->back()
                ->with('error', 'Este método de pago tiene transacciones, así que no se puede eliminar. Desactívalo para ocultarlo sin perder tu historial.');
        }

        $paymentMethod->delete();

        return redirect()->back()
            ->with('success', 'Método de pago eliminado correctamente');
    }
}
