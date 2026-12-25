<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::enum(ComplaintStatus::class)],
            'category_id' => ['nullable', 'integer'],
            'ward_no' => ['nullable', 'integer'],
            'assigned' => ['nullable', 'string', 'max:20'], // "me", "none" or a user id
            'open' => ['nullable', 'boolean'],
            'flagged' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $assigned = $filters['assigned'] ?? null;

        $complaints = Complaint::query()
            ->with(['category', 'assignee'])
            ->withCount('supporters')
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where('reference', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($request->boolean('open'), fn (Builder $q) => $q->open())
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->where('category_id', $id))
            ->when($filters['ward_no'] ?? null, fn (Builder $q, $ward) => $q->where('ward_no', $ward))
            ->when($assigned === 'me', fn (Builder $q) => $q->where('assigned_to', $user->id))
            ->when($assigned === 'none', fn (Builder $q) => $q->whereNull('assigned_to'))
            ->when(is_string($assigned) && ctype_digit($assigned), fn (Builder $q) => $q->where('assigned_to', (int) $assigned))
            ->when($request->boolean('flagged'), fn (Builder $q) => $q->whereNotNull('suspected_duplicate_of'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.complaints.index', [
            'complaints' => $complaints,
            'categories' => Category::query()->ordered()->get(['id', 'name']),
            'staff' => User::query()->municipal()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'wardCount' => (int) config('nagar.wards'),
        ]);
    }

    public function show(Request $request, Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        $complaint->load([
            'user', 'category', 'images', 'assignee', 'statusLogs.user', 'supporters',
            'suspectedDuplicateOf.images', 'duplicateOf', 'mergedReports',
        ]);

        $user = $request->user();

        return view('admin.complaints.show', [
            'complaint' => $complaint,
            'canUpdateStatus' => $user->can('updateStatus', $complaint),
            'nextStatuses' => $complaint->status->transitionsFor($user),
            'staff' => $user->can('assign', $complaint)
                ? User::query()->municipal()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'role'])
                : collect(),
        ]);
    }
}
