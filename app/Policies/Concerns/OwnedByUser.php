<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Reglas compartidas: solo el dueño del registro (user_id) puede editarlo o borrarlo.
 * Si no es suyo se responde 404 en lugar de 403, para no revelar que el ID existe.
 */
trait OwnedByUser
{
    public function update(User $user, Model $model): Response
    {
        return $this->ownedBy($user, $model);
    }

    public function delete(User $user, Model $model): Response
    {
        return $this->ownedBy($user, $model);
    }

    private function ownedBy(User $user, Model $model): Response
    {
        return (int) $model->user_id === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
