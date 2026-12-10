<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeEvaluators(Builder $query): Builder
    {
        return $query->role('evaluator');
    }

    /**
     * @return HasMany<Assignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'evaluator_id');
    }

    /**
     * @return BelongsToMany<Work, $this>
     */
    public function assignedWorks(): BelongsToMany
    {
        return $this->belongsToMany(Work::class, 'assignments', 'evaluator_id', 'work_id')
            ->withPivot('is_self_assigned')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Symposium, $this>
     */
    public function symposiums(): BelongsToMany
    {
        return $this->belongsToMany(Symposium::class, 'symposium_evaluator', 'user_id', 'symposium_id')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Symposium, $this>
     */
    public function symposia(): BelongsToMany
    {
        return $this->symposiums();
    }
}
