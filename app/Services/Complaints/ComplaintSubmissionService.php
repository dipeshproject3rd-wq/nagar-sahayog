<?php

namespace App\Services\Complaints;

use App\Enums\ComplaintStatus;
use App\Enums\LocationSource;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use App\Services\Photos\PhotoProcessor;
use App\Services\Photos\TemporaryUploadStore;
use App\Support\Geo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ComplaintSubmissionService
{
    /** A pin further than this from the photo's GPS is not counted as "exif". */
    private const EXIF_TOLERANCE_METERS = 25;

    public function __construct(
        private readonly PhotoProcessor $photos,
        private readonly TemporaryUploadStore $uploads,
        private readonly DuplicateDetector $duplicates,
    ) {}

    /**
     * Create a complaint from validated form data and a staged upload.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $upload
     */
    public function submit(User $user, array $data, array $upload): Complaint
    {
        // One submission per upload at a time (stops double-clicks and two tabs racing).
        $lock = Cache::lock('complaint-submit:'.$upload['token'], 60);

        if (! $lock->get()) {
            throw ValidationException::withMessages([
                'upload_token' => 'This complaint is already being submitted. Please wait a moment.',
            ]);
        }

        try {
            return $this->createComplaint($user, $data, $upload);
        } finally {
            $lock->release();
        }
    }

    /**
     * "Same pothole": follow the existing complaint instead of creating a new one.
     *
     * @param  array<string, mixed>  $upload
     */
    public function support(User $user, Complaint $complaint, array $upload): void
    {
        if (! $complaint->isOwnedBy($user)) {
            $complaint->supporters()->syncWithoutDetaching([$user->id]);
        }

        $this->uploads->forget($upload['token']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $upload
     */
    private function createComplaint(User $user, array $data, array $upload): Complaint
    {
        $category = Category::query()->findOrFail((int) $data['category_id']);
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];

        // Never trust the browser: "exif" only if the photo really had GPS
        // AND the submitted pin is where that GPS says.
        $source = LocationSource::from($data['location_source']);
        if ($source === LocationSource::Exif && (
            $upload['exif_latitude'] === null
            || Geo::distanceMeters($latitude, $longitude, (float) $upload['exif_latitude'], (float) $upload['exif_longitude'])
                > self::EXIF_TOLERANCE_METERS
        )) {
            $source = LocationSource::Manual;
        }

        // The server always re-checks for duplicates.
        $bestMatch = null;
        if ($category->checks_duplicates && ! empty($upload['phash'])) {
            $bestMatch = $this->duplicates
                ->findMatches($upload['phash'], $upload['hash_algorithm'], $category->id, $latitude, $longitude)
                ->first();
        }

        try {
            $paths = $this->photos->promote($upload);
        } catch (Throwable $exception) {
            // The staged files are gone or unreadable: ask for the photo again instead of a 500 error.
            report($exception);
            $this->uploads->forget($upload['token']);

            throw ValidationException::withMessages([
                'upload_token' => 'Your photo upload has expired. Please add the photo again.',
            ]);
        }

        try {
            $complaint = DB::transaction(function () use ($user, $data, $upload, $category, $latitude, $longitude, $source, $bestMatch, $paths) {
                $complaint = new Complaint([
                    'category_id' => $category->id,
                    'description' => $data['description'],
                    'ward_no' => $data['ward_no'] ?? null,
                    'landmark' => $data['landmark'] ?? null,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'location_source' => $source,
                ]);
                $complaint->user()->associate($user);
                $complaint->status = ComplaintStatus::Pending;
                $complaint->suspected_duplicate_of = $bestMatch?->complaint->id;
                $complaint->suspected_duplicate_distance = $bestMatch?->hamming;
                $complaint->save();

                $complaint->images()->create([
                    'original_path' => $paths['original_path'],
                    'display_path' => $paths['display_path'],
                    'phash' => $upload['phash'],
                    'hash_algorithm' => $upload['hash_algorithm'],
                    'exif_latitude' => $upload['exif_latitude'],
                    'exif_longitude' => $upload['exif_longitude'],
                    'exif_taken_at' => $upload['exif_taken_at'],
                    'width' => $upload['width'],
                    'height' => $upload['height'],
                    'size_bytes' => $upload['size_bytes'],
                ]);

                $complaint->statusLogs()->create([
                    'user_id' => $user->id,
                    'from_status' => null,
                    'to_status' => ComplaintStatus::Pending,
                    'note' => 'Complaint submitted.',
                ]);

                return $complaint;
            });
        } catch (Throwable $exception) {
            // The original was already moved, so this upload token can't be reused.
            $this->photos->deletePromoted($paths);
            $this->uploads->forget($upload['token']);
            throw $exception;
        }

        $this->uploads->forget($upload['token']);

        return $complaint;
    }
}
