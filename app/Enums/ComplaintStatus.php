<?php

namespace App\Enums;

use App\Models\User;

enum ComplaintStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Rejected = 'rejected';
    case Duplicate = 'duplicate';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
            self::Rejected => 'Rejected',
            self::Duplicate => 'Duplicate',
        };
    }

    /** Tailwind classes for the status badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::InProgress => 'bg-blue-100 text-blue-800',
            self::Resolved => 'bg-green-100 text-green-800',
            self::Rejected => 'bg-slate-200 text-slate-700',
            self::Duplicate => 'bg-purple-100 text-purple-800',
        };
    }

    /** Marker colour on the admin map. */
    public function mapColor(): string
    {
        return match ($this) {
            self::Pending => '#d97706',
            self::InProgress => '#2563eb',
            self::Resolved => '#16a34a',
            self::Rejected => '#64748b',
            self::Duplicate => '#9333ea',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::InProgress], true);
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return [self::Pending->value, self::InProgress->value];
    }

    /**
     * The workflow: which status can follow which.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::InProgress, self::Resolved, self::Rejected, self::Duplicate],
            self::InProgress => [self::Pending, self::Resolved, self::Rejected, self::Duplicate],
            self::Resolved => [self::InProgress],
            self::Rejected => [self::Pending],
            self::Duplicate => [self::Pending],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /**
     * Statuses this user may pick in the status form.
     * "Duplicate" is never picked by hand (only the admin's merge sets it).
     * Staff cannot reject.
     *
     * @return list<self>
     */
    public function transitionsFor(User $user): array
    {
        $choices = array_filter(
            $this->allowedTransitions(),
            fn (self $status) => $status !== self::Duplicate,
        );

        if (! $user->isAdmin()) {
            $choices = array_filter(
                $choices,
                fn (self $status) => in_array($status, [self::Pending, self::InProgress, self::Resolved], true),
            );
        }

        return array_values($choices);
    }
}
