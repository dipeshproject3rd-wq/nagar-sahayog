<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ComplaintImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'original_path', 'display_path', 'phash', 'hash_algorithm',
        'exif_latitude', 'exif_longitude', 'exif_taken_at', 'width', 'height', 'size_bytes',
    ];

    protected $hidden = ['original_path'];

    protected function casts(): array
    {
        return [
            'complaint_id' => 'integer',
            'exif_latitude' => 'float',
            'exif_longitude' => 'float',
            'exif_taken_at' => 'datetime',
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
        ];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    /** Public URL of the clean display copy (never the original). */
    public function displayUrl(): string
    {
        return Storage::disk('public')->url($this->display_path);
    }
}
