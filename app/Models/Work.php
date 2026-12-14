<?php

namespace App\Models;

use App\Enums\WorkStatus;
use App\Enums\WorkTypePresentation;
use Database\Factories\WorkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Work extends Model
{
    /** @use HasFactory<WorkFactory> */
    use HasFactory;

    protected $table = 'works';

    protected $fillable = [
        'symposium_id',
        'code',
        'title',
        'thematic_area_id',
        'location',
        'schedule',
        'uuid',
        'type_presentation',
    ];

    protected $attributes = [
        'status' => WorkStatus::Active->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schedule' => 'datetime',
            'status' => WorkStatus::class,
            'type_presentation' => WorkTypePresentation::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Work $work): void {
            if (empty($work->uuid)) {
                $work->uuid = (string) Str::uuid7();
            }
        });

        static::updating(function (Work $work): void {
            if ($work->isDirty('uuid')) {
                $work->uuid = (string) $work->getOriginal('uuid');
            }
        });
    }

    /**
     * @return BelongsTo<Symposium, $this>
     */
    public function symposium(): BelongsTo
    {
        return $this->belongsTo(Symposium::class);
    }

    /**
     * @return BelongsTo<ThematicArea, $this>
     */
    public function thematicArea(): BelongsTo
    {
        return $this->belongsTo(ThematicArea::class);
    }

    /**
     * @return HasMany<Presenter, $this>
     */
    public function presenters(): HasMany
    {
        return $this->hasMany(Presenter::class)
            ->orderByDesc('is_main')
            ->orderBy('id');
    }

    /**
     * @return HasOne<Presenter, $this>
     */
    public function mainPresenter(): HasOne
    {
        return $this->hasOne(Presenter::class)
            ->where('is_main', true);
    }

    /**
     * @return HasMany<Assignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function evaluators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'assignments', 'work_id', 'evaluator_id')
            ->withPivot('is_self_assigned')
            ->withTimestamps();
    }
    public function evaluations()
    {
        return $this->hasManyThrough(Evaluation::class, Assignment::class);
    }

    public function hasReachedMaxEvaluations(): bool {
        if(is_null($this->symposium->max_evaluations_per_work)){
            return false;
        }
        return $this->evaluations()->count() >= $this->symposium->max_evaluations_per_work;
    }
    

    public function isAbsent(): bool
    {
        return $this->status === WorkStatus::Absent;
    }

    /**
     * @param  Builder<Work>  $query
     * @return Builder<Work>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', WorkStatus::Active->value);
    }

    /**
     * @param  Builder<Work>  $query
     * @return Builder<Work>
     */
    public function scopeAbsent(Builder $query): Builder
    {
        return $query->where('status', WorkStatus::Absent->value);
    }

    public function normalizedPresentationType(): ?string
    {
        return $this->type_presentation?->label();
    }

    /**
     * @return Attribute<string, never>
     */
    protected function presenterNames(): Attribute
    {
        return Attribute::get(function (): string {
            $presenters = $this->relationLoaded('presenters')
                ? $this->presenters->sortBy([
                    ['is_main', 'desc'],
                    ['id', 'asc'],
                ])
                : $this->presenters()->get();

            return $presenters->pluck('name')->implode(', ');
        });
    }
}
