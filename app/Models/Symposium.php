<?php

namespace App\Models;

use App\Enums\SymposiumStatus;
use Database\Factories\SymposiumFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Symposium extends Model
{
    /** @use HasFactory<SymposiumFactory> */
    use HasFactory;

    protected $table = 'symposia';

    protected $fillable = [
        'name',
        'edition',
        'start_date',
        'end_date',
        'description',
        'max_evaluations_per_work'
    ];

    protected $attributes = [
        'status' => SymposiumStatus::Draft->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => SymposiumStatus::class,
        ];
    }

    /**
     * @return HasMany<Criterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(Criterion::class)
            ->orderBy('display_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<Work, $this>
     */
    public function works(): HasMany
    {
        return $this->hasMany(Work::class);
    }

    /**
     * @return HasMany<ThematicArea, $this>
     */
    public function thematicAreas(): HasMany
    {
        return $this->hasMany(ThematicArea::class)->orderBy('name');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function evaluators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'symposium_evaluator', 'symposium_id', 'user_id')
            ->withTimestamps()
            ->orderBy('users.name');
    }

    public function hasEvaluator(User $user): bool
    {
        return $this->evaluators()->whereKey($user->id)->exists();
    }

    public function hasEvaluations(): bool
    {
        return Evaluation::query()
            ->whereHas('assignment.work', fn (Builder $query) => $query->where('symposium_id', $this->id))
            ->exists();
    }

    /**
     * @param  Builder<Symposium>  $query
     * @return Builder<Symposium>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->withStatus(SymposiumStatus::Active);
    }

    /**
     * @param  Builder<Symposium>  $query
     * @return Builder<Symposium>
     */
    public function scopeWithStatus(Builder $query, SymposiumStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }
}
