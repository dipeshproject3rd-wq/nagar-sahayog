<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\Complaints\ComplaintSubmissionService;
use App\Services\Complaints\DuplicateDetector;
use App\Services\Photos\TemporaryUploadStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ComplaintSupportController extends Controller
{
    /** "This is the same problem": follow the existing complaint instead of filing a new one. */
    public function store(
        Request $request,
        Complaint $complaint,
        TemporaryUploadStore $uploads,
        DuplicateDetector $detector,
        ComplaintSubmissionService $service,
    ): JsonResponse {
        $data = $request->validate([
            'upload_token' => ['required', 'uuid'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $upload = $uploads->find($data['upload_token'], $request->user());

        if (! $upload) {
            throw ValidationException::withMessages([
                'upload_token' => 'Your photo upload has expired. Please add the photo again.',
            ]);
        }

        // Only allow following a complaint that really matched this photo and place,
        // so nobody can attach themselves to random complaints by changing the URL.
        $isGenuineMatch = $detector
            ->findMatches($upload['phash'], $upload['hash_algorithm'], $complaint->category_id, (float) $data['latitude'], (float) $data['longitude'])
            ->contains(fn ($match) => $match->complaint->id === $complaint->id);

        if (! $isGenuineMatch) {
            throw ValidationException::withMessages([
                'complaint' => 'That complaint does not match your photo and location. Please submit yours as a new complaint.',
            ]);
        }

        $service->support($request->user(), $complaint, $upload);

        $request->session()->flash('success', $complaint->isOwnedBy($request->user())
            ? 'You had already reported this problem. Its progress is shown below.'
            : "Thank you. You are now following complaint {$complaint->reference} and will see its progress here.");

        return response()->json(['redirect' => route('citizen.complaints.show', $complaint)]);
    }
}
