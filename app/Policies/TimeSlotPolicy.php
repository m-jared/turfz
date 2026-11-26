<?php

namespace App\Policies;

use App\Models\TimeSlot;
use App\Models\User;

class TimeSlotPolicy
{
    public function update(User $user, TimeSlot $slot): bool
    {
        return $user->isOwner() && $slot->arena->user_id === $user->id;
    }

    public function delete(User $user, TimeSlot $slot): bool
    {
        return $this->update($user, $slot);
    }
}
