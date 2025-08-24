<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Offering extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'branch_id',
        'user_id',
    ];

    /**
     * The partitions that belong to the offering.
     */
    public function partitions(): BelongsToMany
    {
        return $this->belongsToMany(Partition::class, 'partition_offering');
    }
}
