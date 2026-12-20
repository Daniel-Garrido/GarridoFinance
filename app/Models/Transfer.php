<?php

namespace App\Models;

use App\Models\Concerns\HasMovementDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Transfer extends Model
{
    use HasMovementDate;

    protected $fillable = [
    'user_id',
    'date',
    'amount',
    'from_account_id',
    'to_account_id',
    'description'
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    // Búsqueda por descripción, cuenta origen o cuenta destino; vacía no filtra
    public function scopeSearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $like = '%' . $search . '%';
        $query->where(function ($q) use ($like) {
            $q->where('description', 'like', $like)
                ->orWhereHas('fromAccount', fn($a) => $a->where('name', 'like', $like))
                ->orWhereHas('toAccount', fn($a) => $a->where('name', 'like', $like));
        });
    }

    //
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function fromAccount()
    {
        return $this->belongsTo(\App\Models\Account::class, 'from_account_id');
    }

    public function toAccount()
    {
        return $this->belongsTo(\App\Models\Account::class, 'to_account_id');
    }
}
