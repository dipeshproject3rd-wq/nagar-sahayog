<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_only_update_complaints_assigned_to_them(): void
    {
        $staff = User::factory()->staff()->create();
        $complaint = Complaint::factory()->create();

        $this->actingAs($staff)
            ->patch(route('admin.complaints.status', $complaint), ['status' => 'in_progress'])
            ->assertForbidden();

        $complaint->forceFill(['assigned_to' => $staff->id])->save();

        $this->actingAs($staff)
            ->patch(route('admin.complaints.status', $complaint), ['status' => 'in_progress'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ComplaintStatus::InProgress, $complaint->fresh()->status);
    }

    public function test_resolving_needs_a_note_and_is_logged(): void
    {
        $admin = User::factory()->admin()->create();
        $complaint = Complaint::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.complaints.status', $complaint), ['status' => 'resolved'])
            ->assertSessionHasErrors('note');

        $this->actingAs($admin)
            ->patch(route('admin.complaints.status', $complaint), ['status' => 'resolved', 'note' => 'Filled with asphalt.'])
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Resolved, $complaint->status);
        $this->assertNotNull($complaint->resolved_at);
        $this->assertDatabaseHas('complaint_status_logs', [
            'complaint_id' => $complaint->id,
            'user_id' => $admin->id,
            'from_status' => 'pending',
            'to_status' => 'resolved',
        ]);
    }

    public function test_an_invalid_transition_is_refused(): void
    {
        $admin = User::factory()->admin()->create();
        $complaint = Complaint::factory()->withStatus(ComplaintStatus::Resolved)->create();

        $this->actingAs($admin)
            ->patch(route('admin.complaints.status', $complaint), ['status' => 'rejected', 'note' => 'Not valid.'])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_can_assign_and_the_assignment_is_logged(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $complaint = Complaint::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.complaints.assign', $complaint), ['assigned_to' => $staff->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($staff->id, $complaint->fresh()->assigned_to);
        $this->assertDatabaseHas('complaint_status_logs', ['complaint_id' => $complaint->id, 'note' => "Assigned to {$staff->name}."]);
    }

    public function test_admin_can_merge_a_suspected_duplicate(): void
    {
        $admin = User::factory()->admin()->create();
        $original = Complaint::factory()->create();
        $duplicate = Complaint::factory()->create();
        $duplicate->forceFill(['suspected_duplicate_of' => $original->id])->save();

        $this->actingAs($admin)
            ->post(route('admin.duplicates.merge', $duplicate))
            ->assertSessionHasNoErrors();

        $duplicate->refresh();
        $this->assertSame(ComplaintStatus::Duplicate, $duplicate->status);
        $this->assertSame($original->id, $duplicate->duplicate_of);
        $this->assertNull($duplicate->suspected_duplicate_of);
        $this->assertTrue($original->supporters()->where('users.id', $duplicate->user_id)->exists());
    }

    public function test_merging_into_a_closed_complaint_is_refused(): void
    {
        $admin = User::factory()->admin()->create();
        $original = Complaint::factory()->withStatus(ComplaintStatus::Resolved)->create();
        $duplicate = Complaint::factory()->create();
        $duplicate->forceFill(['suspected_duplicate_of' => $original->id])->save();

        $this->actingAs($admin)
            ->post(route('admin.duplicates.merge', $duplicate))
            ->assertSessionHas('error');

        $this->assertSame(ComplaintStatus::Pending, $duplicate->fresh()->status);
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        $complaint = Complaint::factory()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.complaints.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.complaints.show', $complaint))->assertOk();
        $this->actingAs($admin)->get(route('admin.map'))->assertOk();
        $this->actingAs($admin)->getJson(route('admin.map.data'))->assertOk()->assertJsonCount(1, 'complaints');
        $this->actingAs($admin)->get(route('admin.duplicates.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();
    }
}
