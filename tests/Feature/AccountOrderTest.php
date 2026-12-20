<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las cuentas salen en el mismo orden en toda la app: por posición y,
 * las que no tienen, al final por nombre.
 */
class AccountOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_follow_the_same_order_everywhere(): void
    {
        $user = User::factory()->create();
        foreach (['Zeta' => null, 'Ahorro' => 2, 'Alfa' => null, 'Billetera' => 1] as $name => $position) {
            Account::create(['user_id' => $user->id, 'name' => $name, 'type' => 'bank', 'is_active' => true])
                ->forceFill(['position' => $position])->save();
        }

        $expected = ['Billetera', 'Ahorro', 'Alfa', 'Zeta'];
        $this->actingAs($user);

        foreach (['accounts.index', 'transactions.index', 'transfers.index', 'dashboard.index'] as $route) {
            $response = $this->get(route($route))->assertOk();
            $this->assertSame($expected, $response->viewData('accounts')->pluck('name')->all(), $route);
        }
        $this->assertSame($expected, $response->viewData('dashboardAccounts')->pluck('name')->all());
    }
}
