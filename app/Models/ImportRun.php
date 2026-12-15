<?php

namespace App\Models;

use App\Enums\Importer;
use App\Enums\ImportRunStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportRun extends KModel
{
    // Table name
    const string TABLE_NAME = 'import_runs';
    protected $table = self::TABLE_NAME;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'importer' => Importer::class,
            'is_forced' => 'bool',
            'is_dry_run' => 'bool',
            'status' => ImportRunStatus::class,
            'stats' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * The person who started the run.
     *
     * @return BelongsTo
     */
    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /**
     * The contributions the run made.
     *
     * @return HasMany
     */
    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }
}
