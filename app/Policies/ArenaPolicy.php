<?php

namespace App\Policies;

use App\Models\Arena;
use App\Models\User;

/**
 * NFR-02: only the owning Turf Owner may change a facility or its slots.
 */
class ArenaPolicy
{
    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Arena $arena): bool
    {
        return $user->isOwner() && $arena->user_id === $user->id;
    }

    public function delete(User $user, Arena $arena): bool
    {
        return $this->update($user, $arena);
    }

    public function manageSlots(User $user, Arena $arena): bool
    {
        return $this->update($user, $arena);
    }
}
