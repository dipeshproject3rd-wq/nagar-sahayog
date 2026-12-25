<?php

namespace App\Actions\Fortify;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * Register a new CITIZEN. Staff/admin roles are only given by an admin.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $input['email'] = strtolower(trim((string) ($input['email'] ?? '')));
        $input['phone'] = preg_replace('/\D+/', '', (string) ($input['phone'] ?? ''));

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['required', 'string', 'regex:/^(97|98)\d{8}$/'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ], [
            'phone.regex' => 'Enter a 10-digit Nepali mobile number starting with 97 or 98.',
        ])->validate();

        $user = new User([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => $input['password'], // hashed automatically by the "hashed" cast
        ]);
        $user->role = UserRole::Citizen;
        $user->save();

        return $user;
    }
}
