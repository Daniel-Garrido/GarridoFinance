<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cada sección carga sin errores con datos reales (detecta roturas tras
 * actualizar dependencias o tocar vistas).
 */
class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_section_renders_with_data(): void
    {
        $user = User::factory()->create();
        $bank = Account::create(['user_id' => $user->id, 'name' => 'Banco', 'type' => 'bank', 'is_active' => true]);
        $cash = Account::create(['user_id' => $user->id, 'name' => 'Efectivo', 'type' => 'cash', 'is_active' => true]);
        $category = Category::create(['user_id' => $user->id, 'name' => 'Comida', 'type' => 'expense', 'is_active' => true]);
        $method = PaymentMethod::create(['user_id' => $user->id, 'name' => 'Débito', 'is_active' => true]);

        Transaction::create([
            'user_id' => $user->id, 'date' => now()->toDateString(), 'type' => 'expense', 'amount' => 120,
            'account_id' => $bank->id, 'category_id' => $category->id, 'payment_method_id' => $method->id,
        ]);
        Transfer::create([
            'user_id' => $user->id, 'date' => now()->toDateString(), 'amount' => 50,
            'from_account_id' => $bank->id, 'to_account_id' => $cash->id,
        ]);

        foreach (['dashboard.index', 'accounts.index', 'categories.index', 'payment-methods.index',
                  'transactions.index', 'transfers.index', 'profile.index'] as $route) {
            $this->actingAs($user)->get(route($route))->assertOk();
        }
    }
}
