<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupDay extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['id', 'group_id', 'date', 'transport_cost'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function labourEntries(): HasMany
    {
        return $this->hasMany(LabourEntry::class);
    }
}
