<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as BaseRedirectResponse;
use Throwable;

/**
 * "Continue with Google" — for CITIZENS only.
 */
class GoogleController extends Controller
{
    public function redirect(): BaseRedirectResponse
    {
        // select_account: always let the person choose which Google account (useful on shared computers).
        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->fail('Google sign-in was cancelled or failed. Please try again.');
        }

        $raw = $google->getRaw();
        $email = strtolower(trim((string) $google->getEmail()));
        $verified = filter_var($raw['email_verified'] ?? $raw['verified_email'] ?? false, FILTER_VALIDATE_BOOL);

        if ($email === '' || ! $verified) {
            return $this->fail('Your Google account has no verified email address. Please register with email and password instead.');
        }

        $user = User::query()->where('google_id', $google->getId())->first()
            ?? User::query()->where('email', $email)->first();

        // Municipal accounts are controlled by the administrator and always use a password.
        if ($user && ! $user->isCitizen()) {
            return $this->fail('Municipal staff and administrators must log in with their email and password.');
        }

        if ($user && ! $user->is_active) {
            return $this->fail('Your account has been deactivated. Please contact the municipality office.');
        }

        if (! $user) {
            $user = new User([
                'name' => $google->getName() ?: Str::before($email, '@'),
                'email' => $email,
            ]);
            $user->role = UserRole::Citizen;
        } elseif ($user->email_verified_at === null) {
            // Someone registered this email with a password but never proved they own it.
            // Remove that password so it cannot be used to take over the real owner's account.
            $user->password = null;
        }

        $user->forceFill([
            'google_id' => (string) $google->getId(),
            'email_verified_at' => $user->email_verified_at ?? now(), // Google already verified the email
        ])->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}