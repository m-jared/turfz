<?php

namespace App\Actions\Jetstream;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Jetstream\Contracts\DeletesUsers;

/**
 * DR-03: when a user deletes their account their name and contact details are
 * removed, but anonymised booking rows are kept for statistics and the forecaster.
 */
class DeleteUser implements DeletesUsers
{
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->deleteProfilePhoto();
            $user->tokens->each->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $hasHistory = Booking::where('user_id', $user->id)->exists()
                || Booking::whereIn('arena_id', $user->arenas()->pluck('id'))->exists();

            if (! $hasHistory) {
                $user->delete();

                return;
            }

            // Turfs with booking history cannot be deleted; hide them instead.
            $user->arenas()->update(['is_active' => false]);
            $user->recommendations()->delete();

            $user->forceFill([
                'name' => 'Deleted user',
                'email' => 'deleted-'.$user->id.'-'.Str::random(6).'@deleted.turfz.invalid',
                'phone' => '',
                'preferred_location' => null,
                'password' => Str::random(40),
                'remember_token' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
        });
    }
}
