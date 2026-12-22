<?php

namespace App\Services\Photos;

use Intervention\Image\ImageManager;
use InvalidArgumentException;
use Jenssegers\ImageHash\ImageHash;
use Jenssegers\ImageHash\Implementation;
use Jenssegers\ImageHash\Implementations\AverageHash;
use Jenssegers\ImageHash\Implementations\BlockHash;
use Jenssegers\ImageHash\Implementations\DifferenceHash;
use Jenssegers\ImageHash\Implementations\PerceptualHash;

/**
 * Wraps jenssegers/imagehash. Hashes are stored as zero-padded hex strings
 * (16 characters for a 64-bit hash) so they compare reliably.
 */
final class PerceptualHasher
{
    public const ALGORITHMS = ['difference', 'perceptual', 'average', 'block'];

    public function hash(string $absolutePath, ?string $algorithm = null): string
    {
        $algorithm ??= (string) config('nagar.duplicate.algorithm', 'difference');

        $hasher = new ImageHash($this->implementation($algorithm), ImageManager::gd());

        return self::bitsToHex($hasher->hash($absolutePath)->toBits());
    }

    /** Number of bits that differ between two hex hashes (0 = identical). */
    public static function distance(string $hexA, string $hexB): int
    {
        $length = max(strlen($hexA), strlen($hexB));
        $a = str_pad(strtolower($hexA), $length, '0', STR_PAD_LEFT);
        $b = str_pad(strtolower($hexB), $length, '0', STR_PAD_LEFT);

        if ($length === 0 || ! ctype_xdigit($a) || ! ctype_xdigit($b)) {
            throw new InvalidArgumentException('Hashes must be non-empty hexadecimal strings.');
        }

        $distance = 0;

        // Compare 8 hex characters (32 bits) at a time: always fits in a PHP integer.
        foreach (str_split($a, 8) as $index => $chunk) {
            $other = substr($b, $index * 8, 8);
            $distance += substr_count(decbin(hexdec($chunk) ^ hexdec($other)), '1');
        }

        return $distance;
    }

    public static function bitLength(string $hex): int
    {
        return strlen($hex) * 4;
    }

    private static function bitsToHex(string $bits): string
    {
        $bits = str_pad($bits, (int) ceil(strlen($bits) / 4) * 4, '0', STR_PAD_LEFT);
        $hex = '';

        foreach (str_split($bits, 4) as $nibble) {
            $hex .= dechex(bindec($nibble));
        }

        return $hex;
    }

    private function implementation(string $algorithm): Implementation
    {
        return match ($algorithm) {
            'difference' => new DifferenceHash(),
            'perceptual' => new PerceptualHash(),
            'average' => new AverageHash(),
            'block' => new BlockHash(),
            default => throw new InvalidArgumentException("Unknown hash algorithm [{$algorithm}]."),
        };
    }
}