<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckDuplicateRequest;
use App\Models\Category;
use App\Services\Complaints\DuplicateDetector;
use App\Services\Complaints\DuplicateMatch;
use App\Services\Photos\TemporaryUploadStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class DuplicateCheckController extends Controller
{
    public function __invoke(CheckDuplicateRequest $request, TemporaryUploadStore $uploads, DuplicateDetector $detector): JsonResponse
    {
        $upload = $uploads->find($request->validated('upload_token'), $request->user());

        if (! $upload) {
            throw ValidationException::withMessages([
                'upload_token' => 'Your photo upload has expired. Please add the photo again.',
            ]);
        }

        $category = Category::query()->findOrFail($request->integer('category_id'));

        if (! $category->checks_duplicates || empty($upload['phash'])) {
            return response()->json(['matches' => []]);
        }

        $matches = $detector->findMatches(
            hash: $upload['phash'],
            algorithm: $upload['hash_algorithm'],
            categoryId: $category->id,
            latitude: (float) $request->validated('latitude'),
            longitude: (float) $request->validated('longitude'),
        );

        // Only what the citizen needs to decide. Never the other reporter's identity.
        return response()->json([
            'matches' => $matches->map(fn (DuplicateMatch $match) => [
                'reference' => $match->complaint->reference,
                'status' => $match->complaint->status->label(),
                'reported' => $match->complaint->created_at->diffForHumans(),
                'distance_meters' => (int) round($match->meters),
                'similarity' => $match->similarityPercent(),
                'image_url' => $match->image->displayUrl(),
                'support_url' => route('citizen.complaints.support', $match->complaint),
            ])->values(),
        ]);
    }
}
