<?php

namespace App\Services\Photos;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

final class PhotoProcessor
{
    public function __construct(
        private readonly ExifGpsReader $exif,
        private readonly PerceptualHasher $hasher,
        private readonly TemporaryUploadStore $uploads,
    ) {}

    /**
     * Step 1 of a complaint: keep the original privately, read its GPS, build a
     * clean display copy, hash it, and remember everything under a token.
     *
     * @return array<string, mixed>
     */
    public function stage(UploadedFile $file, User $user): array
    {
        $token = (string) Str::uuid();
        $directory = TemporaryUploadStore::directory($token);
        $disk = Storage::disk('local'); // storage/app/private — never public
        $extension = strtolower($file->guessExtension() ?: 'jpg');

        $originalPath = $file->storeAs($directory, 'original.'.$extension, 'local');

        if ($originalPath === false) {
            throw new RuntimeException('Could not save the uploaded photo.');
        }

        try {
            // 1) EXIF first, from the untouched original.
            $gps = $this->exif->read($disk->path($originalPath));

            // 2) Clean copy: upright, max 1600 px, JPEG, no metadata.
            $displayPath = $directory.'/display.jpg';
            $size = $this->makeDisplayCopy($disk->path($originalPath), $disk->path($displayPath));

            // 3) Hash the clean copy, so phone rotation flags cannot change the hash.
            $algorithm = (string) config('nagar.duplicate.algorithm', 'difference');
            $phash = $this->hasher->hash($disk->path($displayPath), $algorithm);
        } catch (Throwable $exception) {
            $disk->deleteDirectory($directory);
            report($exception);

            throw ValidationException::withMessages([
                'photo' => 'This file could not be read as a photo. Please choose a JPG or PNG image.',
            ]);
        }

        $meta = [
            'token' => $token,
            'user_id' => $user->id,
            'original_path' => $originalPath,
            'display_path' => $displayPath,
            'extension' => $extension,
            'phash' => $phash,
            'hash_algorithm' => $algorithm,
            'exif_latitude' => $gps['latitude'] ?? null,
            'exif_longitude' => $gps['longitude'] ?? null,
            'exif_taken_at' => isset($gps['taken_at']) ? $gps['taken_at']->toDateTimeString() : null,
            'width' => $size['width'],
            'height' => $size['height'],
            'size_bytes' => (int) $file->getSize(),
        ];

        $this->uploads->put($token, $meta);

        return $meta;
    }

    /**
     * Upright (auto-rotated from EXIF orientation), at most N px, JPEG, metadata removed.
     * GD never copies EXIF into the new file, so GPS cannot leak into the public copy.
     *
     * @return array{width: int, height: int}
     */
    public function makeDisplayCopy(string $source, string $destination): array
    {
        $max = (int) config('nagar.uploads.display_max_size', 1600);

        $image = ImageManager::gd()->read($source); // auto-orientation is on by default
        $image->scaleDown(width: $max, height: $max);
        $image->toJpeg(quality: (int) config('nagar.uploads.display_quality', 80), strip: true)->save($destination);

        return ['width' => $image->width(), 'height' => $image->height()];
    }

    /**
     * Move a staged upload to permanent storage.
     * Original → private disk, display copy → public disk.
     *
     * @param  array<string, mixed>  $meta
     * @return array{original_path: string, display_path: string}
     */
    public function promote(array $meta): array
    {
        $local = Storage::disk('local');
        $public = Storage::disk('public');
        $folder = now()->format('Y/m');
        $name = (string) Str::uuid();

        $originalPath = "complaints/originals/{$folder}/{$name}.{$meta['extension']}";
        $displayPath = "complaints/{$folder}/{$name}.jpg";

        if (! $local->move($meta['original_path'], $originalPath)) {
            throw new RuntimeException('Could not move the original photo.');
        }

        if (! $public->put($displayPath, $local->get($meta['display_path']))) {
            $local->delete($originalPath);
            throw new RuntimeException('Could not save the display photo.');
        }

        $local->delete($meta['display_path']);

        return ['original_path' => $originalPath, 'display_path' => $displayPath];
    }

    /** Undo promote() if saving the complaint fails. */
    public function deletePromoted(array $paths): void
    {
        Storage::disk('local')->delete($paths['original_path']);
        Storage::disk('public')->delete($paths['display_path']);
    }
}
