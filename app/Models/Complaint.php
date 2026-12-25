<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use App\Enums\LocationSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * user_id, status, assigned_to, reference and the duplicate columns are NOT
 * fillable. Services and controllers set them explicitly.
 */
class Complaint extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'description', 'ward_no', 'landmark', 'latitude', 'longitude', 'location_source'];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'category_id' => 'integer',
            'assigned_to' => 'integer',
            'status' => ComplaintStatus::class,
            'location_source' => LocationSource::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'ward_no' => 'integer',
            'suspected_duplicate_of' => 'integer',
            'suspected_duplicate_distance' => 'integer',
            'duplicate_of' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Human-friendly reference such as NS-2026-000123, set right after insert.
        static::created(function (Complaint $complaint): void {
            $complaint->reference = sprintf('NS-%s-%06d', $complaint->created_at->format('Y'), $complaint->id);
            $complaint->saveQuietly();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ComplaintImage::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ComplaintStatusLog::class)->latest('id');
    }

    public function supporters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'complaint_supporters')->withTimestamps();
    }

    public function suspectedDuplicateOf(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'suspected_duplicate_of');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'duplicate_of');
    }

    /** Other reports that an admin merged into this complaint. */
    public function mergedReports(): HasMany
    {
        return $this->hasMany(Complaint::class, 'duplicate_of');
    }

    /** Pending or in progress. Usage: Complaint::open()->get() */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', ComplaintStatus::openValues());
    }

    /** Complaints the citizen filed or supports. */
    public function scopeVisibleToCitizen(Builder $query, User $user): void
    {
        $query->where(function (Builder $inner) use ($user) {
            $inner->where('user_id', $user->id)
                ->orWhereHas('supporters', fn (Builder $supporters) => $supporters->where('users.id', $user->id));
        });
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * Change status safely: locks the row, checks the workflow and writes a log entry.
     */
    public function transitionTo(ComplaintStatus $to, ?User $actor, ?string $note = null): void
    {
        DB::transaction(function () use ($to, $actor, $note): void {
            $from = static::query()
                ->whereKey($this->getKey())
                ->lockForUpdate()
                ->firstOrFail(['id', 'status'])
                ->status;

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "A complaint cannot move from {$from->label()} to {$to->label()}.",
                ]);
            }

            $this->status = $to;

            if ($to === ComplaintStatus::Resolved) {
                $this->resolved_at = now();
            } elseif ($to->isOpen()) {
                $this->resolved_at = null;
            }

            if ($from === ComplaintStatus::Duplicate) {
                $this->duplicate_of = null;
            }

            $this->save();

            $this->statusLogs()->create([
                'user_id' => $actor?->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
            ]);
        });
    }

    /** Assign (or unassign with null) and write a log entry. */
    public function assignTo(?User $assignee, User $actor): void
    {
        DB::transaction(function () use ($assignee, $actor): void {
            $this->assigned_to = $assignee?->id;
            $this->save();

            $this->statusLogs()->create([
                'user_id' => $actor->id,
                'from_status' => $this->status,
                'to_status' => $this->status,
                'note' => $assignee ? "Assigned to {$assignee->name}." : 'Assignment removed.',
            ]);
        });
    }
}
