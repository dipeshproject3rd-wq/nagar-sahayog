<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\User;
use Tests\TestCase;

class ComplaintStatusTest extends TestCase
{
    public function test_workflow_rules(): void
    {
        $this->assertTrue(ComplaintStatus::Pending->canTransitionTo(ComplaintStatus::InProgress));
        $this->assertTrue(ComplaintStatus::Resolved->canTransitionTo(ComplaintStatus::InProgress));
        $this->assertFalse(ComplaintStatus::Resolved->canTransitionTo(ComplaintStatus::Rejected));
        $this->assertFalse(ComplaintStatus::Rejected->canTransitionTo(ComplaintStatus::Resolved));
    }

    public function test_staff_cannot_reject_and_nobody_picks_duplicate_by_hand(): void
    {
        $staff = new User();
        $staff->role = UserRole::Staff;
        $admin = new User();
        $admin->role = UserRole::Admin;

        $this->assertNotContains(ComplaintStatus::Rejected, ComplaintStatus::Pending->transitionsFor($staff));
        $this->assertContains(ComplaintStatus::Rejected, ComplaintStatus::Pending->transitionsFor($admin));
        $this->assertNotContains(ComplaintStatus::Duplicate, ComplaintStatus::Pending->transitionsFor($admin));
    }
}