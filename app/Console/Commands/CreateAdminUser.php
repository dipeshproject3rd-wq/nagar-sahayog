<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdminUser extends Command
{
    protected $signature = 'nagar:create-admin';

    protected $description = 'Create (or update) an administrator account interactively';

    public function handle(): int
    {
        $name = text(label: 'Full name', required: true);

        $email = strtolower(trim(text(
            label: 'Email address',
            required: true,
            validate: fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL)
                ? null
                : 'Enter a valid email address.',
        )));

        $phone = text(
            label: 'Mobile number',
            placeholder: '98XXXXXXXX',
            required: true,
            validate: fn (string $value) => preg_match('/^(97|98)\d{8}$/', $value)
                ? null
                : 'Enter a 10-digit number starting with 97 or 98.',
        );

        $password = password(
            label: 'Password',
            required: true,
            validate: fn (string $value) => strlen($value) >= 10 ? null : 'Use at least 10 characters.',
            hint: 'At least 10 characters.',
        );

        $user = User::query()->firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $name,
            'phone' => $phone,
            'password' => $password,
            'role' => UserRole::Admin,
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->components->info("Administrator account ready: {$email}");

        return self::SUCCESS;
    }
}
