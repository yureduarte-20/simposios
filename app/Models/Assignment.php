<?php

namespace App\Models;

use Database\Factories\AssignmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Assignment extends Model
{
    /** @use HasFactory<AssignmentFactory> */
    use HasFactory;

    protected $table = 'assignments';

    protected $fillable = [
        'work_id',
        'evaluator_id',
        'is_self_assigned',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_self_assigned' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_self_assigned' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    /**
     * @return HasOne<Evaluation, $this>
     */
    public function evaluation(): HasOne
    {
        return $this->hasOne(Evaluation::class);
    }

    /**
     * @param  Builder<Assignment>  $query
     * @return Builder<Assignment>
     */
    public function scopeForEvaluator(Builder $query, User $user): Builder
    {
        return $query->where('evaluator_id', $user->id);
    }

    public static function exists(Work $work, User $user): bool
    {
        return static::query()
            ->where('work_id', $work->id)
            ->where('evaluator_id', $user->id)
            ->exists();
    }
}
