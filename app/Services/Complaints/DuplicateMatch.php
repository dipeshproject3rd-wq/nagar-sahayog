<?php

namespace App\Services\Complaints;

use App\Models\Complaint;
use App\Models\ComplaintImage;

final readonly class DuplicateMatch
{
    public function __construct(
        public Complaint $complaint,
        public ComplaintImage $image,
        public int $hamming,
        public float $meters,
        public int $bits,
    ) {}

    /** 100 = identical hashes, 0 = every bit different. */
    public function similarityPercent(): int
    {
        return (int) round((1 - $this->hamming / max($this->bits, 1)) * 100);
    }
}
