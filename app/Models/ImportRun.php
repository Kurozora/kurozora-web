<?php

namespace App\Models;

use App\Enums\Importer;
use App\Enums\ImportRunStatus;
use App\Services\ImportRunTracker;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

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
     * The run the current work belongs to.
     *
     * @return ImportRun|null
     */
    public static function current(): ?ImportRun
    {
        return app(ImportRunTracker::class)->current();
    }

    /**
     * Add the counts to the run's stats in one statement.
     *
     * @param array $values
     * @param bool  $isIncrement
     *
     * @return void
     */
    public function addToStats(array $values, bool $isIncrement = true): void
    {
        $expression = 'COALESCE(stats, JSON_OBJECT())';
        $bindings = [];

        foreach ($values as $key => $value) {
            if (!preg_match('/^[a-z_]+$/', $key)) {
                throw new InvalidArgumentException('Invalid stats key ' . $key . '.');
            }

            $path = "'$." . $key . "'";
            $expression = $isIncrement
                ? 'JSON_SET(' . $expression . ', ' . $path . ', COALESCE(JSON_EXTRACT(stats, ' . $path . '), 0) + ?)'
                : 'JSON_SET(' . $expression . ', ' . $path . ', ? + 0)';
            $bindings[] = $value;
        }

        if (empty($bindings) || !$this->exists) {
            return;
        }

        DB::update('UPDATE ' . self::TABLE_NAME . ' SET stats = ' . $expression . ' WHERE id = ?', [...$bindings, $this->id]);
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
