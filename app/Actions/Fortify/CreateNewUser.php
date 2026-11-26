<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\KenyanPhone;
use App\Support\Phone;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

/**
 * FR-01: a visitor registers as a Player or a Turf Owner with name, email,
 * phone number and password. Email verification is required before first login.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_PLAYER, User::ROLE_OWNER])],
            'phone' => ['required', 'string', 'max:20', new KenyanPhone()],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'preferred_location' => ['nullable', Rule::in(array_keys(config('turfz.areas')))],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ], [], ['role' => 'account type'])->validate();

        return User::create([
            'name' => $input['name'],
            'role' => $input['role'],
            'phone' => Phone::normalize($input['phone']),
            'email' => $input['email'],
            'preferred_location' => $input['preferred_location'] ?? null,
            'password' => Hash::make($input['password']),
        ]);
    }
}
