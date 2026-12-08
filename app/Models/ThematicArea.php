<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ThematicArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'symposium_id',
        'name',
        'normalized_name',
    ];

    /**
     * @return BelongsTo<Symposium, $this>
     */
    public function symposium(): BelongsTo
    {
        return $this->belongsTo(Symposium::class);
    }

    /**
     * @return HasMany<Work, $this>
     */
    public function works(): HasMany
    {
        return $this->hasMany(Work::class);
    }
}
