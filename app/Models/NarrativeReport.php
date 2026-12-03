<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * ✅ What happened during an approved facility reservation, written by the faculty member.
 *    submitted → noted by the Program Head, or returned (needs revision) → submitted again.
 */
class NarrativeReport extends Model
{
    public const SUBMITTED = 'submitted';
    public const NOTED     = 'noted';
    public const RETURNED  = 'returned';

    /** How the room was left. */
    public const CONDITIONS = [
        'good'    => 'Good — clean and in order',
        'minor'   => 'Minor issues',
        'damaged' => 'Damaged',
    ];

    public const MAX_PHOTOS = 5;

    /** Tabs on the Program Head / Admin list ("missing" = ended reservations with no report). */
    public const LIST_TABS = [
        'submitted' => 'To review',
        'returned'  => 'Needs revision',
        'noted'     => 'Noted',
        'missing'   => 'No report yet',
    ];

    protected $fillable = [
        'request_id',
        'user_id',
        'department_id',
        'title',
        'narrative',
        'attendees',
        'facility_condition',
        'condition_notes',
        'remarks',
        'photos',
        'status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'review_remarks',
        'admin_noted_by',
        'admin_noted_at',
    ];

    protected function casts(): array
    {
        return [
            'photos'       => 'array',
            'attendees'    => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at'  => 'datetime',
            'admin_noted_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** The Admin who noted it (the "Received by" line on the printout). */
    public function adminNoter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_noted_by');
    }

    /** ✅ The Admin notes it only after the Program Head has, and only once. */
    public function canAdminNote(): bool
    {
        return $this->status === self::NOTED && ! $this->admin_noted_at;
    }

    /** The faculty member can still change it (not noted yet). */
    public function isEditable(): bool
    {
        return $this->status !== self::NOTED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::NOTED    => 'Noted',
            self::RETURNED => 'Needs revision',
            default        => 'Submitted',
        };
    }

    /** Key for <x-portal.status>: green / red / yellow. */
    public function statusTone(): string
    {
        return match ($this->status) {
            self::NOTED    => 'approved',
            self::RETURNED => 'rejected',
            default        => 'submitted',
        };
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->facility_condition] ?? ucfirst((string) $this->facility_condition);
    }

    /** Public URLs of the attached photos. */
    public function photoUrls(): array
    {
        return collect($this->photos ?? [])
            ->map(fn ($path) => Storage::disk('public')->url($path))
            ->all();
    }
}
