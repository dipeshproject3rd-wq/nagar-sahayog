<?php

namespace App\Services\Photos;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Reads GPS coordinates from a photo's EXIF metadata.
 * Always call it on the ORIGINAL file: resizing/re-encoding removes EXIF.
 */
final class ExifGpsReader
{
    /**
     * @return array{latitude: float, longitude: float, taken_at: ?CarbonImmutable}|null
     */
    public function read(string $absolutePath): ?array
    {
        if (! function_exists('exif_read_data') || ! is_file($absolutePath)) {
            return null;
        }

        $exif = @exif_read_data($absolutePath, null, true);

        if (! is_array($exif) || empty($exif['GPS']) || ! is_array($exif['GPS'])) {
            return null;
        }

        $gps = $exif['GPS'];
        $latitude = $this->toDecimal($gps['GPSLatitude'] ?? null, $gps['GPSLatitudeRef'] ?? null);
        $longitude = $this->toDecimal($gps['GPSLongitude'] ?? null, $gps['GPSLongitudeRef'] ?? null);

        if ($latitude === null || $longitude === null) {
            return null;
        }

        // Out of range, or 0,0 (what some cameras write when they have no fix).
        if (abs($latitude) > 90 || abs($longitude) > 180 || (abs($latitude) < 1e-6 && abs($longitude) < 1e-6)) {
            return null;
        }

        return [
            'latitude' => round($latitude, 7),
            'longitude' => round($longitude, 7),
            'taken_at' => $this->takenAt($exif),
        ];
    }

    /**
     * ["26/1", "38/1", "4560/100"] + "N"  →  26.646
     */
    public function toDecimal(mixed $parts, mixed $reference): ?float
    {
        if (! is_array($parts) || count($parts) < 3) {
            return null;
        }

        $parts = array_values($parts);
        $degrees = $this->rational($parts[0]);
        $minutes = $this->rational($parts[1]);
        $seconds = $this->rational($parts[2]);

        if ($degrees === null || $minutes === null || $seconds === null) {
            return null;
        }

        $decimal = $degrees + ($minutes / 60) + ($seconds / 3600);
        $reference = strtoupper(trim((string) $reference));

        return in_array($reference, ['S', 'W'], true) ? -$decimal : $decimal;
    }

    private function rational(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        if (str_contains($value, '/')) {
            [$numerator, $denominator] = array_map('floatval', explode('/', $value, 2));

            if ($denominator == 0.0) {
                return $numerator == 0.0 ? 0.0 : null; // "0/0" means zero on some phones
            }

            return $numerator / $denominator;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function takenAt(array $exif): ?CarbonImmutable
    {
        $raw = $exif['EXIF']['DateTimeOriginal'] ?? $exif['IFD0']['DateTime'] ?? null;

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('Y:m:d H:i:s', trim($raw)) ?: null;
        } catch (Throwable) {
            return null;
        }
    }
}
