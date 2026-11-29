<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Montos fuera de decimal(12,2) se rechazan con un mensaje (no error 500),
 * y no quedan enlaces a pantallas que no existen.
 */
class AmountAndLinksTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Account $bank;
    private Account $cash;
    private Category $category;
    private PaymentMethod $method;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->bank = Account::create(['user_id' => $this->user->id, 'name' => 'Banco', 'type' => 'bank', 'is_active' => true]);
        $this->cash = Account::create(['user_id' => $this->user->id, 'name' => 'Efectivo', 'type' => 'cash', 'is_active' => true]);
        $this->category = Category::create(['user_id' => $this->user->id, 'name' => 'Comida', 'type' => 'expense', 'is_active' => true]);
        $this->method = PaymentMethod::create(['user_id' => $this->user->id, 'name' => 'Débito', 'is_active' => true]);
    }

    private function transaction(string $amount): array
    {
        return [
            'date' => '2026-11-01', 'type' => 'expense', 'amount' => $amount,
            'account_id' => $this->bank->id, 'category_id' => $this->category->id,
            'payment_method_id' => $this->method->id, 'is_historical' => 0,
        ];
    }

    private function transfer(string $amount): array
    {
        return [
            'date' => '2026-11-01', 'amount' => $amount,
            'from_account_id' => $this->bank->id, 'to_account_id' => $this->cash->id,
        ];
    }

    public function test_amount_too_large_is_rejected_with_message(): void
    {
        $this->actingAs($this->user)
            ->post(route('transactions.store'), $this->transaction('10000000000'))
            ->assertSessionHasErrors(['amount' => 'El monto no puede ser mayor a 9,999,999,999.99.']);

        $this->actingAs($this->user)
            ->post(route('transfers.store'), $this->transfer('10000000000'))
            ->assertSessionHasErrors(['amount' => 'El monto no puede ser mayor a 9,999,999,999.99.']);

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_maximum_amount_is_saved(): void
    {
        $this->actingAs($this->user)
            ->post(route('transactions.store'), $this->transaction('9999999999.99'))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->user)
            ->post(route('transfers.store'), $this->transfer('9999999999.99'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('transfers', 1);
    }

    public function test_no_dead_links_in_menu_or_register(): void
    {
        $this->actingAs($this->user)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertDontSee('Ajustes')
            ->assertDontSee('href=""', false);

        // El registro está cerrado en pruebas (no existe route('register')),
        // así que se revisa la plantilla en vez de generarla
        $register = file_get_contents(resource_path('views/auth/register.blade.php'));
        $this->assertStringNotContainsString('Términos de servicio', $register);
        $this->assertStringNotContainsString('href="#"', $register);
    }
}
