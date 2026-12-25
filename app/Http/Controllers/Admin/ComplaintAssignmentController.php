<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ComplaintAssignmentController extends Controller
{
    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('assign', $complaint);

        $data = $request->validate([
            'assigned_to' => [
                'nullable', 'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->whereIn('role', [UserRole::Staff->value, UserRole::Admin->value])
                    ->where('is_active', true)),
            ],
        ]);

        $assignee = isset($data['assigned_to']) ? User::query()->find($data['assigned_to']) : null;

        if ($assignee?->id === $complaint->assigned_to) {
            return back()->with('success', 'Nothing changed.');
        }

        $complaint->assignTo($assignee, $request->user());

        return back()->with('success', $assignee ? "Assigned to {$assignee->name}." : 'Assignment removed.');
    }
}
