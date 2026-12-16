<?php

namespace App\Policies;

use App\Models\Tp;
use App\Models\User;
use App\Services\TpProgressService;
use Illuminate\Auth\Access\Response;

class TpPolicy
{
    public function __construct(private readonly TpProgressService $progress) {}

    /** Mes TP SQL : seul l'auteur les gère ; ceux des autres et de la plateforme répondent 404. */
    public function update(User $user, Tp $tp): Response
    {
        return $tp->owner_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function delete(User $user, Tp $tp): Response
    {
        return $this->update($user, $tp);
    }

    /** Un TP verrouillé (TP précédent non terminé) n'est pas accessible. */
    public function view(User $user, Tp $tp): Response
    {
        return $this->progress->isLocked($user, $tp)
            ? Response::deny('Termine d’abord le TP précédent.')
            : Response::allow();
    }
}
