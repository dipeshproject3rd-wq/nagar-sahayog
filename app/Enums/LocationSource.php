<?php

namespace App\Enums;

enum LocationSource: string
{
    case Exif = 'exif';
    case Browser = 'browser';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Exif => 'Read from photo (EXIF GPS)',
            self::Browser => 'Device location',
            self::Manual => 'Pinned on map',
        };
    }
}
