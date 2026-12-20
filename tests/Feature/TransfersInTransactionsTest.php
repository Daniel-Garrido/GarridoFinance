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
 * La vista de transacciones también muestra las transferencias y permite crearlas,
 * sin agregarlas al filtro de tipo.
 */
class TransfersInTransactionsTest extends TestCase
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
        $this->actingAs($this->user);
    }

    private function expense(string $date, string $description): void
    {
        Transaction::create([
            'user_id' => $this->user->id, 'date' => $date, 'type' => 'expense', 'amount' => 10, 'description' => $description,
            'account_id' => $this->bank->id, 'category_id' => $this->category->id, 'payment_method_id' => $this->method->id,
        ]);
    }

    private function transfer(string $date, string $description): Transfer
    {
        return Transfer::create([
            'user_id' => $this->user->id, 'date' => $date, 'amount' => 50, 'description' => $description,
            'from_account_id' => $this->bank->id, 'to_account_id' => $this->cash->id,
        ]);
    }

    private function listed(array $query = []): array
    {
        return $this->get(route('transactions.index', $query))->assertOk()
            ->viewData('movements')->getCollection()->pluck('description')->all();
    }

    public function test_transfers_are_mixed_by_date_and_respect_filters(): void
    {
        $this->expense('2026-01-01', 'gasto viejo');
        $this->transfer('2026-02-02', 'traspaso');
        $this->expense('2026-03-03', 'gasto nuevo');

        // Las de otro usuario nunca aparecen
        $other = User::factory()->create();
        $account = Account::create(['user_id' => $other->id, 'name' => 'Ajena', 'type' => 'bank', 'is_active' => true]);
        Transfer::create(['user_id' => $other->id, 'date' => '2026-02-02', 'amount' => 1, 'description' => 'ajena',
            'from_account_id' => $account->id, 'to_account_id' => $account->id]);

        $this->assertSame(['gasto nuevo', 'traspaso', 'gasto viejo'], $this->listed());
        $this->assertSame(['traspaso'], $this->listed(['period' => 'month', 'month' => '2026-02']));
        $this->assertSame(['traspaso'], $this->listed(['q' => 'Efectivo']));

        // Con tipo o categoría solo salen transacciones
        $this->assertSame(['gasto nuevo', 'gasto viejo'], $this->listed(['type' => 'expense']));
        $this->assertSame(['gasto nuevo', 'gasto viejo'], $this->listed(['category_id' => $this->category->id]));

        // El filtro de tipo no tiene opción de transferencia
        $this->get(route('transactions.index'))->assertDontSee('data-value="transfer"', false);
    }

    public function test_pagination_counts_both_without_repeating(): void
    {
        foreach (range(1, 15) as $i) {
            $this->expense('2026-05-05', "g$i");
            $this->transfer('2026-05-05', "t$i");
        }

        $all = [...$this->listed(), ...$this->listed(['page' => 2])];
        $this->assertCount(30, $all);
        $this->assertCount(30, array_unique($all));
    }

    public function test_transfer_created_edited_and_deleted_from_transactions_returns_there(): void
    {
        $url = route('transactions.index', ['q' => 'x']);
        $data = ['_form' => 'create_transfer', 'date' => '2026-05-05', 'amount' => 75,
            'from_account_id' => $this->bank->id, 'to_account_id' => $this->cash->id];

        $this->from($url)->post(route('transfers.store'), $data)->assertRedirect($url)->assertSessionHasNoErrors();
        $transfer = Transfer::firstOrFail();
        $this->from($url)->put(route('transfers.update', $transfer), [...$data, 'amount' => 80])->assertRedirect($url);
        $this->assertEquals(80, $transfer->fresh()->amount);
        $this->from($url)->delete(route('transfers.destroy', $transfer))->assertRedirect($url);
        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_invalid_transfer_reopens_its_own_modal(): void
    {
        foreach (['transactions.index', 'transfers.index'] as $route) {
            $this->from(route($route))->followingRedirects()->post(route('transfers.store'), [
                '_form' => 'create_transfer', 'date' => '2026-05-05', 'amount' => 75,
                'from_account_id' => $this->bank->id, 'to_account_id' => $this->bank->id,
            ])->assertOk()
                ->assertSee('La cuenta destino debe ser distinta de la cuenta origen.')
                ->assertSee("getElementById('createTransferModal')).show()", false)
                ->assertDontSee("getElementById('createTransactionModal')).show()", false);
        }
    }
}
