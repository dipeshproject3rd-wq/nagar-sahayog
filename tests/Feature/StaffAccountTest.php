<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StaffAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_staff_account_and_an_invitation_is_sent(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Hari Thapa', 'email' => 'Hari@Example.com', 'phone' => '9801234567', 'role' => 'staff',
            ])
            ->assertRedirect(route('admin.users.index'));

        $staff = User::query()->where('email', 'hari@example.com')->firstOrFail();
        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertNull($staff->password);
        Notification::assertSentTo($staff, StaffInvitation::class);
    }

    public function test_the_invited_person_sets_their_own_password_and_can_log_in(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Hari Thapa', 'email' => 'hari@example.com', 'phone' => '9801234567', 'role' => 'staff',
        ]);
        $staff = User::query()->where('email', 'hari@example.com')->firstOrFail();

        $token = null;
        Notification::assertSentTo($staff, StaffInvitation::class, function (StaffInvitation $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->post(route('logout'));

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'hari@example.com',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newpass123', $staff->fresh()->password));
    }

    public function test_staff_cannot_create_accounts(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.users.store'), [
            'name' => 'X', 'email' => 'x@example.com', 'phone' => '9801234567', 'role' => 'admin',
        ])->assertForbidden();
    }

    public function test_the_form_cannot_create_citizens(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'X', 'email' => 'x@example.com', 'phone' => '9801234567', 'role' => 'citizen',
        ])->assertSessionHasErrors('role');
    }

    public function test_a_citizen_cannot_be_promoted_to_staff(): void
    {
        $admin = User::factory()->admin()->create();
        $citizen = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $citizen), ['role' => 'staff', 'is_active' => 1])
            ->assertSessionHasErrors('role');

        $this->assertSame(UserRole::Citizen, $citizen->fresh()->role);
    }

    public function test_staff_can_be_changed_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $staff), ['role' => 'admin', 'is_active' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame(UserRole::Admin, $staff->fresh()->role);
    }
}
