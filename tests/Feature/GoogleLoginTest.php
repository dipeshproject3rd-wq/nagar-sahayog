<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogle(string $email, bool $verified = true, string $id = 'google-123'): void
    {
        $googleUser = (new GoogleUser())
            ->setRaw(['sub' => $id, 'email' => $email, 'email_verified' => $verified])
            ->map(['id' => $id, 'name' => 'Sita Rai', 'email' => $email]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_a_new_google_user_becomes_a_verified_citizen_and_must_add_a_phone(): void
    {
        $this->fakeGoogle('sita@example.com');

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'sita@example.com')->firstOrFail();
        $this->assertSame(UserRole::Citizen, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('google-123', $user->google_id);
        $this->assertNull($user->password);

        // No phone yet: every app page sends them to "complete your profile".
        $this->get(route('dashboard'))->assertRedirect(route('profile.complete'));

        $this->post(route('profile.complete.store'), ['phone' => '9812345678'])
            ->assertRedirect(route('dashboard'));
        $this->assertSame('9812345678', $user->fresh()->phone);
    }

    public function test_an_existing_citizen_is_linked_not_duplicated(): void
    {
        $citizen = User::factory()->create(['email' => 'sita@example.com']);
        $this->fakeGoogle('sita@example.com');

        $this->get(route('auth.google.callback'))->assertRedirect();

        $this->assertAuthenticatedAs($citizen);
        $this->assertSame('google-123', $citizen->fresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_an_unverified_password_on_the_same_email_is_removed(): void
    {
        // Someone registered the email but never verified it: they must not keep access.
        $impostor = User::factory()->unverified()->create(['email' => 'sita@example.com']);
        $this->fakeGoogle('sita@example.com');

        $this->get(route('auth.google.callback'));

        $this->assertNull($impostor->fresh()->password);
        $this->assertNotNull($impostor->fresh()->email_verified_at);
    }

    public function test_staff_cannot_use_google_login(): void
    {
        User::factory()->staff()->create(['email' => 'staff@example.com']);
        $this->fakeGoogle('staff@example.com');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_an_unverified_google_email_is_refused(): void
    {
        $this->fakeGoogle('sita@example.com', verified: false);

        $this->get(route('auth.google.callback'))->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_account_without_a_password_cannot_log_in_with_a_password(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['password' => null])->save();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'anything123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}