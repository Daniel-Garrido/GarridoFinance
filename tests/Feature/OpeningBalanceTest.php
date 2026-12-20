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
 * El saldo que se escribe en el formulario es el que queda en la cuenta, y no cuenta como ingreso.
 */
class OpeningBalanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function data(array $extra = []): array
    {
        return ['name' => 'Banco', 'type' => 'bank', 'is_active' => 1, ...$extra];
    }

    public function test_opening_balance_counts_in_balances_but_not_as_income(): void
    {
        $this->actingAs($this->user)
            ->post(route('accounts.store'), $this->data(['balance' => '1000.50']))
            ->assertSessionHasNoErrors();

        // La cuenta de otra persona no debe sumar al total
        Account::create($this->data(['user_id' => User::factory()->create()->id, 'opening_balance' => 777]));

        $account = Account::where('user_id', $this->user->id)->firstOrFail();
        $category = Category::create(['user_id' => $this->user->id, 'name' => 'Comida', 'type' => 'expense', 'is_active' => true]);
        $method = PaymentMethod::create(['user_id' => $this->user->id, 'name' => 'Débito', 'is_active' => true]);
        Transaction::create([
            'user_id' => $this->user->id, 'date' => now(), 'type' => 'expense', 'amount' => 200,
            'account_id' => $account->id, 'category_id' => $category->id, 'payment_method_id' => $method->id,
        ]);

        $index = $this->get(route('accounts.index'))->assertOk();
        $this->assertEquals(800.50, $index->viewData('totalBalance'));
        $this->assertEquals(800.50, $index->viewData('accounts')->first()->balance);

        $dashboard = $this->get(route('dashboard.index'))->assertOk();
        $this->assertEquals(800.50, $dashboard->viewData('dashboardAccounts')->first()->balance);
        $this->assertEquals(0, $dashboard->viewData('yearIncome'));
    }

    // Cuenta con saldo 800: 1000 de saldo inicial menos un gasto de 200
    private function accountWithExpense(): Account
    {
        $account = Account::create($this->data(['user_id' => $this->user->id, 'opening_balance' => 1000]));
        $this->expense($account, 200);

        return $account;
    }

    private function expense(Account $account, float $amount): void
    {
        $category = Category::firstOrCreate(['user_id' => $this->user->id, 'name' => 'Comida', 'type' => 'expense'], ['is_active' => true]);
        $method = PaymentMethod::firstOrCreate(['user_id' => $this->user->id, 'name' => 'Débito'], ['is_active' => true]);
        Transaction::create([
            'user_id' => $this->user->id, 'date' => now(), 'type' => 'expense', 'amount' => $amount,
            'account_id' => $account->id, 'category_id' => $category->id, 'payment_method_id' => $method->id,
        ]);
    }

    public function test_edit_form_shows_current_balance_and_typed_amount_becomes_the_balance(): void
    {
        $account = $this->accountWithExpense();
        $cash = Account::create(['user_id' => $this->user->id, 'name' => 'Efectivo', 'type' => 'cash', 'is_active' => true]);
        Transfer::create(['user_id' => $this->user->id, 'date' => now(), 'amount' => 100, 'from_account_id' => $account->id, 'to_account_id' => $cash->id]);

        $this->actingAs($this->user)->get(route('accounts.index'))
            ->assertSee('data-balance="700.00"', false)
            ->assertDontSee('Saldo inicial');

        foreach (['1350.75', '-50', '0'] as $balance) {
            $this->put(route('accounts.update', $account), $this->data(['balance' => $balance, '_balance_shown' => '700.00']))
                ->assertSessionHasNoErrors();
            $this->assertEquals((float) $balance, $account->fresh()->currentBalance());
        }

        $this->assertEquals(100, $cash->fresh()->currentBalance());
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_balance_is_kept_when_not_changed(): void
    {
        $account = $this->accountWithExpense();
        $this->actingAs($this->user);

        // Se registró un gasto de 50 con el formulario ya abierto (mostraba 800)
        $this->expense($account, 50);
        $this->put(route('accounts.update', $account), $this->data(['name' => 'Nuevo', 'balance' => '800', '_balance_shown' => '800.00']))
            ->assertSessionHasNoErrors();
        $this->assertEquals(750, $account->fresh()->currentBalance());
        $this->assertSame('Nuevo', $account->fresh()->name);

        // Vacío o ausente: tampoco cambia
        $this->put(route('accounts.update', $account), $this->data(['balance' => '']))->assertSessionHasNoErrors();
        $this->put(route('accounts.update', $account), $this->data())->assertSessionHasNoErrors();
        $this->assertEquals(750, $account->fresh()->currentBalance());
    }

    public function test_invalid_balance_is_rejected(): void
    {
        $this->actingAs($this->user);

        foreach (['abc', '10000000000', '-10000000000'] as $value) {
            $this->post(route('accounts.store'), $this->data(['balance' => $value]))
                ->assertSessionHasErrors('balance');
        }
        $this->assertDatabaseCount('accounts', 0);

        // Cabe como saldo, pero no el saldo inicial que resultaría (máximo + 200 de gastos)
        $account = $this->accountWithExpense();
        $this->put(route('accounts.update', $account), $this->data(['balance' => '9999999999.99']))
            ->assertSessionHasErrors('balance');
        $this->assertEquals(800, $account->fresh()->currentBalance());
    }
}
