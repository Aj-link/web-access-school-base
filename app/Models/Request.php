<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Request extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'request_type_id',
        'purpose',
        'status',
        'current_responsibility_center_id',
    ];

    public function user():BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department():BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function requestType():BelongsTo
    {
        return $this->belongsTo(RequestType::class);
    }

    public function responsibilityCenter():BelongsTo
    {
        return $this->belongsTo(ResponsibilityCenter::class, 'current_responsibility_center_id');
    }
    public function items():HasMany
    {
        return $this->hasMany(RequestItem::class);
    }

    public function schedules(): BelongsToMany
{
    return $this->belongsToMany(Schedule::class, 'request_schedule');
}

public function approvals(): HasMany
{
    return $this->hasMany(RequestApproval::class);
}

public function notifications(): HasMany
{
    return $this->hasMany(Notification::class);
}

/** ✅ The narrative report written after this facility reservation, if any. */
public function narrativeReport(): HasOne
{
    return $this->hasOne(NarrativeReport::class);
}

}
