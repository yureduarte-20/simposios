<?php

namespace App\Models;

use Database\Factories\PresenterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presenter extends Model
{
    /** @use HasFactory<PresenterFactory> */
    use HasFactory;

    protected $table = 'presenters';

    protected $fillable = [
        'work_id',
        'name',
        'email',
        'institution',
        'is_main',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }
}
