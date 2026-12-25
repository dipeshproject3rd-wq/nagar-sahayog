<?php

namespace App\Services\Complaints;

use App\Models\ComplaintImage;
use App\Services\Photos\PerceptualHasher;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Open complaints, same category, within radius_meters,
 * Hamming distance <= hamming_threshold. Best match first.
 */
final class DuplicateDetector
{
    /**
     * @return Collection<int, DuplicateMatch>
     */
    public function findMatches(
        string $hash,
        string $algorithm,
        int $categoryId,
        float $latitude,
        float $longitude,
        ?int $excludeComplaintId = null,
    ): Collection {
        $threshold = (int) config('nagar.duplicate.hamming_threshold', 10);
        $radius = (float) config('nagar.duplicate.radius_meters', 50);
        [$minLat, $maxLat, $minLng, $maxLng] = Geo::boundingBox($latitude, $longitude, $radius);

        $images = ComplaintImage::query()
            ->whereNotNull('phash')
            ->where('hash_algorithm', $algorithm)
            ->whereHas('complaint', function (Builder $query) use ($categoryId, $minLat, $maxLat, $minLng, $maxLng, $excludeComplaintId) {
                $query->open()
                    ->where('category_id', $categoryId)
                    ->whereBetween('latitude', [$minLat, $maxLat])
                    ->whereBetween('longitude', [$minLng, $maxLng])
                    ->when($excludeComplaintId, fn (Builder $q, int $id) => $q->whereKeyNot($id));
            })
            ->with('complaint')
            ->limit(500)
            ->get();

        return $images
            ->map(fn (ComplaintImage $image) => new DuplicateMatch(
                complaint: $image->complaint,
                image: $image,
                hamming: PerceptualHasher::distance($hash, (string) $image->phash),
                meters: Geo::distanceMeters($latitude, $longitude, $image->complaint->latitude, $image->complaint->longitude),
                bits: PerceptualHasher::bitLength($hash),
            ))
            ->filter(fn (DuplicateMatch $match) => $match->meters <= $radius && $match->hamming <= $threshold)
            ->sortBy([['hamming', 'asc'], ['meters', 'asc']])
            ->unique(fn (DuplicateMatch $match) => $match->complaint->id)
            ->take((int) config('nagar.duplicate.max_candidates', 5))
            ->values();
    }
}
