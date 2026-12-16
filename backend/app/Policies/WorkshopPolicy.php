<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workshop;
use Illuminate\Auth\Access\Response;

/**
 * Chaque utilisateur crée et gère SES workshops (import Markdown, édition).
 * Les workshops de la plateforme (owner_id NULL, exemples) ne sont modifiables par personne
 * depuis l'API : ils viennent des seeders.
 */
class WorkshopPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Workshop $workshop): Response
    {
        return $workshop->owner_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Workshop $workshop): Response
    {
        return $this->update($user, $workshop);
    }
}
