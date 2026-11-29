<?php

namespace App\Policies;

use App\Models\Anotacion;
use App\Models\User;


class AnotacionPolicy
{


    /**
     * El autor de la nota y un admin pueden editarla
     */
    public function update(User $user, Anotacion $anotacion): bool
    {
        return $user->id === $anotacion->user_id || $user->is_admin;
    }

    /**
     * El autor de la nota y un admin pueden borrarla
     */
    public function delete(User $user, Anotacion $anotacion): bool
    {
        return $user->id === $anotacion->user_id || $user->is_admin;
    }
}
