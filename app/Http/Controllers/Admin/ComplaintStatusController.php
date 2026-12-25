<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateComplaintStatusRequest;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ComplaintStatusController extends Controller
{
    public function update(UpdateComplaintStatusRequest $request, Complaint $complaint): RedirectResponse
    {
        $to = ComplaintStatus::from($request->validated('status'));

        if (! in_array($to, $complaint->status->transitionsFor($request->user()), true)) {
            throw ValidationException::withMessages([
                'status' => "You cannot move this complaint from {$complaint->status->label()} to {$to->label()}.",
            ]);
        }

        $complaint->transitionTo($to, $request->user(), $request->validated('note'));

        return back()->with('success', "Status changed to {$to->label()}.");
    }
}
