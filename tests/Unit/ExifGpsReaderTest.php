<?php

namespace Tests\Unit;

use App\Services\Photos\ExifGpsReader;
use PHPUnit\Framework\TestCase;

class ExifGpsReaderTest extends TestCase
{
    public function test_it_converts_degrees_minutes_seconds_to_decimal(): void
    {
        $reader = new ExifGpsReader();

        // 26° 38' 45.6" N = 26.646
        $this->assertEqualsWithDelta(26.646, $reader->toDecimal(['26/1', '38/1', '4560/100'], 'N'), 0.000001);
    }

    public function test_south_and_west_are_negative(): void
    {
        $reader = new ExifGpsReader();

        $this->assertEqualsWithDelta(-33.8688, $reader->toDecimal(['33/1', '52/1', '768/100'], 'S'), 0.0001);
        $this->assertLessThan(0, $reader->toDecimal(['87/1', '59/1', '0/1'], 'W'));
    }

    public function test_bad_values_return_null(): void
    {
        $reader = new ExifGpsReader();

        $this->assertNull($reader->toDecimal(['26/0', '38/1', '0/1'], 'N'));
        $this->assertNull($reader->toDecimal('not-an-array', 'N'));
        $this->assertNull($reader->toDecimal(['26/1'], 'N'));
    }

    public function test_a_photo_without_gps_returns_null(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'exif').'.jpg';
        imagejpeg(imagecreatetruecolor(50, 50), $path);

        $this->assertNull((new ExifGpsReader())->read($path));

        @unlink($path);
    }
}