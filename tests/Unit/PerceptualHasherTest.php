<?php

namespace Tests\Unit;

use App\Services\Photos\PerceptualHasher;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PerceptualHasherTest extends TestCase
{
    public function test_hamming_distance(): void
    {
        $this->assertSame(0, PerceptualHasher::distance('3c3e0e1a3a1e1e1e', '3c3e0e1a3a1e1e1e'));
        $this->assertSame(3, PerceptualHasher::distance('3c3e0e1a3a1e1e1e', '3c3e0e3e3e1e1e1e'));
        $this->assertSame(64, PerceptualHasher::distance('ffffffffffffffff', '0000000000000000'));
        $this->assertSame(4, PerceptualHasher::distance('000000000000000f', '0'));
    }

    public function test_invalid_hash_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PerceptualHasher::distance('xyz', '000');
    }
}
