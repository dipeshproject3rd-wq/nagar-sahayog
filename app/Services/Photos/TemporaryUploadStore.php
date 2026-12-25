<?php

namespace App\Services\Photos;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A photo is uploaded BEFORE the complaint form is submitted. Its files live in
 * storage/app/private/tmp/complaint-uploads/{token}/ and its details are kept in
 * the cache, tied to the user who uploaded it.
 */
final class TemporaryUploadStore
{
    public static function directory(string $token): string
    {
        return 'tmp/complaint-uploads/'.$token;
    }

    /** @param  array<string, mixed>  $meta */
    public function put(string $token, array $meta): void
    {
        Cache::put($this->key($token), $meta, now()->addMinutes((int) config('nagar.uploads.temp_ttl_minutes', 60)));
    }

    /** @return array<string, mixed>|null  null when expired, unknown, or owned by someone else */
    public function find(string $token, User $user): ?array
    {
        if (! Str::isUuid($token)) {
            return null;
        }

        $meta = Cache::get($this->key($token));

        if (! is_array($meta) || (int) ($meta['user_id'] ?? 0) !== (int) $user->id) {
            return null;
        }

        return $meta;
    }

    public function forget(string $token): void
    {
        Cache::forget($this->key($token));
        Storage::disk('local')->deleteDirectory(self::directory($token));
    }

    /** Delete temp folders older than twice the TTL. Returns how many were removed. */
    public function pruneExpired(): int
    {
        $disk = Storage::disk('local');
        $cutoff = now()->subMinutes((int) config('nagar.uploads.temp_ttl_minutes', 60) * 2)->getTimestamp();
        $removed = 0;

        foreach ($disk->directories('tmp/complaint-uploads') as $directory) {
            $newest = collect($disk->files($directory))
                ->map(fn (string $file) => $disk->lastModified($file))
                ->max() ?? 0;

            if ($newest < $cutoff) {
                $disk->deleteDirectory($directory);
                $removed++;
            }
        }

        return $removed;
    }

    private function key(string $token): string
    {
        return 'complaint-upload:'.$token;
    }
}
