<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * El Dashboard no debe romperse con filtros vacíos o inválidos en la URL
 * (por ejemplo, el formulario de gráficas reenvía period vacío).
 */
class DashboardFiltersTest extends TestCase
{
    use RefreshDatabase;

    public static function queries(): array
    {
        return [
            'sin filtros'              => [[]],
            'period vacío (gráficas)'  => [['period' => '', 'week' => '', 'month' => '', 'year' => '', 'chart_mode' => 'month', 'chart_year' => '2026', 'chart_month' => '3']],
            'period inválido'          => [['period' => 'decada']],
            'semana'                   => [['period' => 'week', 'week' => '2026-W10']],
            'año'                      => [['period' => 'year', 'year' => '2025']],
            'mes de gráfica inválido'  => [['chart_mode' => 'month', 'chart_month' => '13', 'chart_year' => '']],
        ];
    }

    #[DataProvider('queries')]
    public function test_dashboard_loads_with_any_filter(array $query): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard.index', $query))
            ->assertOk();
    }
}
