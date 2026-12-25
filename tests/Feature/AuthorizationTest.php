<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('citizen.complaints.index'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_must_verify_their_email_first(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('citizen.complaints.create'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_citizen_cannot_view_someone_elses_complaint(): void
    {
        $complaint = Complaint::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('citizen.complaints.show', $complaint))
            ->assertForbidden();
    }

    public function test_citizen_cannot_open_the_municipal_area(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_staff_cannot_open_admin_only_pages(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.duplicates.index'))->assertForbidden();
    }

    public function test_inactive_users_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_user_deactivated_while_logged_in_is_logged_out(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_registration_always_creates_a_citizen(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ram Sharma',
            'email' => 'Ram@Example.com',
            'phone' => '9812345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'admin', // an attacker's attempt: must be ignored
        ])->assertRedirect();

        $user = User::query()->where('email', 'ram@example.com')->firstOrFail();
        $this->assertSame(UserRole::Citizen, $user->role);
    }
}
