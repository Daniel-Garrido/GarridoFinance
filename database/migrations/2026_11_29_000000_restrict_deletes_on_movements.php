<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Borrar una cuenta, categoría o método de pago ya no elimina sus movimientos:
 * la base de datos lo impide (restrict) y la app sugiere desactivarlo.
 * user_id sigue en cascada para poder borrar la cuenta de usuario completa.
 */
return new class extends Migration
{
    private array $keys = [
        'transactions' => ['account_id' => 'accounts', 'category_id' => 'categories', 'payment_method_id' => 'payment_methods'],
        'transfers'    => ['from_account_id' => 'accounts', 'to_account_id' => 'accounts'],
    ];

    public function up(): void
    {
        $this->rebuild(fn ($foreign) => $foreign->restrictOnDelete());
    }

    public function down(): void
    {
        $this->rebuild(fn ($foreign) => $foreign->cascadeOnDelete());
    }

    private function rebuild(callable $onDelete): void
    {
        foreach ($this->keys as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $onDelete) {
                foreach ($columns as $column => $references) {
                    $blueprint->dropForeign([$column]);
                    $onDelete($blueprint->foreign($column)->references('id')->on($references));
                }
            });
        }
    }
};
