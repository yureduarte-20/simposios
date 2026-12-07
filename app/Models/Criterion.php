<?php

namespace App\Models;

use App\Casts\BigDecimalCast;
use Database\Factories\CriterionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Criterion extends Model
{
    /** @use HasFactory<CriterionFactory> */
    use HasFactory;

    protected $table = 'criteria';

    protected $fillable = [
        'symposium_id',
        'name',
        'description',
        'max_score',
        'display_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_score' => BigDecimalCast::class,
            'display_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Symposium, $this>
     */
    public function symposium(): BelongsTo
    {
        return $this->belongsTo(Symposium::class);
    }
}
