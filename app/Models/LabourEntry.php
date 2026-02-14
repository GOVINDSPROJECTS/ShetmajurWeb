<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabourEntry extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'id',
        'group_day_id',
        'labourer_id',
        'quantity',
        'amount',
        'status',
    ];

    public function groupDay(): BelongsTo
    {
        return $this->belongsTo(GroupDay::class);
    }

    public function labourer(): BelongsTo
    {
        return $this->belongsTo(Labourer::class);
    }
}
