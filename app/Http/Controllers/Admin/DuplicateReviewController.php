<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DuplicateReviewController extends Controller
{
    public function index(): View
    {
        $complaints = Complaint::query()
            ->open()
            ->whereNotNull('suspected_duplicate_of')
            ->with(['category', 'images', 'suspectedDuplicateOf.images'])
            ->latest()
            ->paginate(10);

        return view('admin.duplicates.index', ['complaints' => $complaints]);
    }

    /** Close the new report as a duplicate; its reporter starts following the original. */
    public function merge(Request $request, Complaint $complaint): RedirectResponse
    {
        $original = $complaint->suspectedDuplicateOf;

        if (! $original) {
            return back()->with('error', 'This complaint is no longer flagged as a duplicate.');
        }

        if (! $complaint->status->canTransitionTo(ComplaintStatus::Duplicate)) {
            return back()->with('error', 'Only open complaints can be merged.');
        }

        // Never merge into a complaint that was itself closed or merged since the flag was set.
        if (! $original->status->isOpen()) {
            return back()->with('error', "{$original->reference} is no longer open. Use \"Not a duplicate\" instead.");
        }

        DB::transaction(function () use ($request, $complaint, $original): void {
            if ($complaint->user_id !== $original->user_id) {
                $original->supporters()->syncWithoutDetaching([$complaint->user_id]);
            }

            $complaint->duplicate_of = $original->id;
            $complaint->suspected_duplicate_of = null;
            $complaint->suspected_duplicate_distance = null;
            $complaint->save();

            $complaint->transitionTo(ComplaintStatus::Duplicate, $request->user(), "Merged into {$original->reference}.");
        });

        return back()->with('success', "{$complaint->reference} merged into {$original->reference}.");
    }

    /** The admin checked: it is a different problem. Remove the flag. */
    public function dismiss(Request $request, Complaint $complaint): RedirectResponse
    {
        if ($complaint->suspected_duplicate_of === null) {
            return back()->with('error', 'This complaint is not flagged.');
        }

        $reference = $complaint->suspectedDuplicateOf?->reference;

        DB::transaction(function () use ($request, $complaint, $reference): void {
            $complaint->suspected_duplicate_of = null;
            $complaint->suspected_duplicate_distance = null;
            $complaint->save();

            $complaint->statusLogs()->create([
                'user_id' => $request->user()->id,
                'from_status' => $complaint->status,
                'to_status' => $complaint->status,
                'note' => 'Checked: not a duplicate'.($reference ? " of {$reference}." : '.'),
            ]);
        });

        return back()->with('success', "{$complaint->reference} kept as a separate complaint.");
    }
}
