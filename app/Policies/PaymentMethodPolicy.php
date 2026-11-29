<?php

namespace App\Policies;

use App\Policies\Concerns\OwnedByUser;

// Solo el dueño puede editar o borrar (ver OwnedByUser). Laravel la asocia sola al modelo PaymentMethod.
class PaymentMethodPolicy
{
    use OwnedByUser;
}
