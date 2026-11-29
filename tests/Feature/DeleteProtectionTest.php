<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Borrar una cuenta, categoría o método de pago con movimientos no debe
 * borrar esos movimientos: la app lo rechaza y la base de datos también.
 */
class DeleteProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Account $account;
    private Account $savings;
    private Category $category;
    private PaymentMethod $paymentMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->account = Account::create(['user_id' => $this->user->id, 'name' => 'Banco', 'type' => 'bank', 'is_active' => true]);
        $this->savings = Account::create(['user_id' => $this->user->id, 'name' => 'Ahorro', 'type' => 'bank', 'is_active' => true]);
        $this->category = Category::create(['user_id' => $this->user->id, 'name' => 'Comida', 'type' => 'expense', 'is_active' => true]);
        $this->paymentMethod = PaymentMethod::create(['user_id' => $this->user->id, 'name' => 'Débito', 'is_active' => true]);
    }

    private function makeTransaction(): Transaction
    {
        return Transaction::create([
            'user_id' => $this->user->id,
            'date' => '2026-11-01',
            'type' => 'expense',
            'amount' => 100,
            'account_id' => $this->account->id,
            'category_id' => $this->category->id,
            'payment_method_id' => $this->paymentMethod->id,
        ]);
    }

    public function test_cannot_delete_records_that_have_transactions(): void
    {
        $transaction = $this->makeTransaction();

        foreach ([
            ['accounts', $this->account],
            ['categories', $this->category],
            ['payment-methods', $this->paymentMethod],
        ] as [$route, $model]) {
            $this->actingAs($this->user)
                ->from(route("$route.index"))
                ->delete(route("$route.destroy", $model))
                ->assertRedirect(route("$route.index"))
                ->assertSessionHas('error');

            $this->assertModelExists($model);
        }

        $this->assertModelExists($transaction);
    }

    public function test_cannot_delete_account_used_only_in_a_transfer(): void
    {
        $transfer = Transfer::create([
            'user_id' => $this->user->id,
            'date' => '2026-11-01',
            'amount' => 50,
            'from_account_id' => $this->account->id,
            'to_account_id' => $this->savings->id,
        ]);

        $this->actingAs($this->user)
            ->delete(route('accounts.destroy', $this->savings))
            ->assertSessionHas('error');

        $this->assertModelExists($this->savings);
        $this->assertModelExists($transfer);
    }

    public function test_records_without_movements_can_be_deleted(): void
    {
        $this->actingAs($this->user)
            ->delete(route('accounts.destroy', $this->account))
            ->assertSessionHas('success');

        $this->assertModelMissing($this->account);
    }

    public function test_database_blocks_deleting_an_account_with_transactions(): void
    {
        $this->makeTransaction();

        $this->expectException(QueryException::class);
        $this->account->delete();
    }

    public function test_deleting_the_user_still_removes_all_their_data(): void
    {
        $transaction = $this->makeTransaction();

        $this->actingAs($this->user)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect();

        $this->assertModelMissing($this->user);
        $this->assertModelMissing($transaction);
        $this->assertModelMissing($this->account);
    }

    public function test_registration_and_password_reset_are_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
    }
}
