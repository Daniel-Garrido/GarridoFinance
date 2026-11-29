<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Un usuario solo puede editar o borrar sus propios registros.
 * Si intenta tocar los de otro, recibe 404 y el registro queda intacto.
 */
class OwnershipTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $intruder;
    private Account $account;
    private Account $otherAccount;
    private Category $category;
    private PaymentMethod $paymentMethod;
    private Transaction $transaction;
    private Transfer $transfer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->intruder = User::factory()->create();

        $this->account = Account::create(['user_id' => $this->owner->id, 'name' => 'Banco original', 'type' => 'bank', 'is_active' => true]);
        $this->otherAccount = Account::create(['user_id' => $this->owner->id, 'name' => 'Efectivo', 'type' => 'cash', 'is_active' => true]);
        $this->category = Category::create(['user_id' => $this->owner->id, 'name' => 'Comida', 'type' => 'expense', 'is_active' => true]);
        $this->paymentMethod = PaymentMethod::create(['user_id' => $this->owner->id, 'name' => 'Débito', 'is_active' => true]);

        $this->transaction = Transaction::create([
            'user_id' => $this->owner->id,
            'date' => '2026-11-01',
            'type' => 'expense',
            'amount' => 100,
            'account_id' => $this->account->id,
            'category_id' => $this->category->id,
            'payment_method_id' => $this->paymentMethod->id,
            'description' => 'Original',
            'is_historical' => false,
        ]);

        $this->transfer = Transfer::create([
            'user_id' => $this->owner->id,
            'date' => '2026-11-01',
            'amount' => 50,
            'from_account_id' => $this->account->id,
            'to_account_id' => $this->otherAccount->id,
            'description' => 'Original',
        ]);
    }

    public static function resources(): array
    {
        return [
            'cuenta' => ['account'],
            'categoría' => ['category'],
            'método de pago' => ['paymentMethod'],
            'transacción' => ['transaction'],
            'transferencia' => ['transfer'],
        ];
    }

    /**
     * Para cada recurso: nombre de ruta, registro, datos válidos para editar
     * y el campo que se usa para comprobar si cambió.
     */
    private function resource(string $key): array
    {
        return match ($key) {
            'account' => ['accounts', $this->account,
                ['name' => 'Editado', 'type' => 'bank', 'is_active' => 1], 'name'],
            'category' => ['categories', $this->category,
                ['name' => 'Editado', 'type' => 'expense', 'is_active' => 1], 'name'],
            'paymentMethod' => ['payment-methods', $this->paymentMethod,
                ['name' => 'Editado', 'is_active' => 1], 'name'],
            'transaction' => ['transactions', $this->transaction, [
                'date' => '2026-11-02',
                'type' => 'expense',
                'amount' => 200,
                'account_id' => $this->account->id,
                'category_id' => $this->category->id,
                'payment_method_id' => $this->paymentMethod->id,
                'description' => 'Editado',
                'is_historical' => 0,
            ], 'description'],
            'transfer' => ['transfers', $this->transfer, [
                'date' => '2026-11-02',
                'amount' => 75,
                'from_account_id' => $this->account->id,
                'to_account_id' => $this->otherAccount->id,
                'description' => 'Editado',
            ], 'description'],
        };
    }

    #[DataProvider('resources')]
    public function test_otro_usuario_no_puede_editar(string $key): void
    {
        [$route, $model, $payload, $field] = $this->resource($key);
        $original = $model->$field;

        $this->actingAs($this->intruder)
            ->put(route("$route.update", $model), $payload)
            ->assertNotFound();

        $this->assertSame($original, $model->fresh()->$field);
    }

    #[DataProvider('resources')]
    public function test_otro_usuario_no_puede_borrar(string $key): void
    {
        [$route, $model] = $this->resource($key);

        $this->actingAs($this->intruder)
            ->delete(route("$route.destroy", $model))
            ->assertNotFound();

        $this->assertModelExists($model);
    }

    #[DataProvider('resources')]
    public function test_el_dueno_puede_editar(string $key): void
    {
        [$route, $model, $payload, $field] = $this->resource($key);

        $this->actingAs($this->owner)
            ->put(route("$route.update", $model), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Editado', $model->fresh()->$field);
    }

    #[DataProvider('resources')]
    public function test_el_dueno_puede_borrar(string $key): void
    {
        [$route, $model] = $this->resource($key);

        // Cuentas, categorías y métodos con movimientos no se pueden borrar
        // (ver DeleteProtectionTest), así que aquí se quitan los movimientos antes.
        if (in_array($key, ['account', 'category', 'paymentMethod'], true)) {
            $this->transaction->delete();
            $this->transfer->delete();
        }

        $this->actingAs($this->owner)
            ->delete(route("$route.destroy", $model))
            ->assertRedirect();

        $this->assertModelMissing($model);
    }
}
