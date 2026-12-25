<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintRequest;
use App\Models\Category;
use App\Models\Complaint;
use App\Services\Complaints\ComplaintSubmissionService;
use App\Services\Photos\TemporaryUploadStore;
use App\Support\MapConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $complaints = Complaint::query()
            ->visibleToCitizen($request->user())
            ->with(['category', 'images'])
            ->latest()
            ->paginate(12);

        return view('citizen.complaints.index', ['complaints' => $complaints]);
    }

    public function create(): View
    {
        return view('citizen.complaints.create', [
            'categories' => Category::query()->active()->ordered()->get(),
            'wardCount' => (int) config('nagar.wards'),
            'mapConfig' => MapConfig::forClient(),
            'maxUploadKb' => (int) config('nagar.uploads.max_kb'),
        ]);
    }

    public function store(
        StoreComplaintRequest $request,
        TemporaryUploadStore $uploads,
        ComplaintSubmissionService $service,
    ): RedirectResponse {
        $upload = $uploads->find($request->validated('upload_token'), $request->user());

        if (! $upload) {
            throw ValidationException::withMessages([
                'upload_token' => 'Your photo upload has expired. Please add the photo again.',
            ]);
        }

        $complaint = $service->submit($request->user(), $request->validated(), $upload);

        return redirect()
            ->route('citizen.complaints.show', $complaint)
            ->with('success', "Complaint {$complaint->reference} submitted. You can follow its progress on this page.");
    }

    public function show(Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        $complaint->load(['category', 'images', 'statusLogs', 'duplicateOf'])->loadCount('supporters');

        return view('citizen.complaints.show', ['complaint' => $complaint]);
    }
}
