<?php

namespace App\Console\Commands\Fixers;

use App\Enums\ReactionType;
use App\Models\Comment;
use App\Models\MediaRating;
use App\Models\ParentalGuideEntry;
use App\Models\Post;
use DB;
use Illuminate\Console\Command;
use Laravel\Telescope\Telescope;
use Pulse;

class ReactionCounters extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:reaction_counters {--dry-run : Reports drifted counters without writing anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recomputes every reaction counter from the reactions table, correcting any drift.';

    /**
     * The reactable models and their counter columns.
     *
     * @var array
     */
    const array SOURCES = [
        Comment::class => ['likes_count' => ReactionType::Heart],
        Post::class => ['hearts_count' => ReactionType::Heart, 'reactions_count' => null],
        MediaRating::class => ['helpful_count' => ReactionType::Helpful, 'unhelpful_count' => ReactionType::Unhelpful],
        ParentalGuideEntry::class => ['helpful_count' => ReactionType::Helpful, 'unhelpful_count' => ReactionType::Unhelpful],
    ];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        $dryRun = (bool) $this->option('dry-run');

        foreach (self::SOURCES as $modelClass => $countColumns) {
            foreach ($countColumns as $column => $reactionType) {
                if ($dryRun) {
                    $this->reportDrift($modelClass::TABLE_NAME, $modelClass, $column, $reactionType);
                } else {
                    $this->recomputeCounter($modelClass::TABLE_NAME, $modelClass, $column, $reactionType);
                }
            }
        }

        Pulse::startRecording();
        Telescope::startRecording();

        $this->info($dryRun ? 'Drift check complete.' : 'Reaction counters recomputed.');

        return Command::SUCCESS;
    }

    /**
     * Reports the rows whose stored counter disagrees with the reactions table.
     *
     * @param string   $table
     * @param string   $modelClass
     * @param string   $column
     * @param int|null $reactionType
     *
     * @return void
     */
    private function reportDrift(string $table, string $modelClass, string $column, ?int $reactionType): void
    {
        [$condition, $bindings] = $this->conditionFor($modelClass, $reactionType);

        $drifted = DB::select(
            sprintf(
                'SELECT t.id, t.`%s` AS current_value, COALESCE(r.c, 0) AS correct_value
                 FROM `%s` t
                 LEFT JOIN (
                     SELECT reactable_id, COUNT(*) AS c
                     FROM reactions
                     WHERE reactable_type = ?%s
                     GROUP BY reactable_id
                 ) r ON r.reactable_id = t.id
                 WHERE t.`%s` != COALESCE(r.c, 0)
                 LIMIT 10',
                $column,
                $table,
                $condition,
                $column
            ),
            $bindings
        );

        $this->info($table . '.' . $column . ': ' . count($drifted) . ' drifted row(s) shown (up to 10).');

        foreach ($drifted as $row) {
            $this->line('  ' . json_encode($row));
        }
    }

    /**
     * Recomputes one denormalized reaction counter from the reactions table.
     *
     * @param string   $table
     * @param string   $modelClass
     * @param string   $column
     * @param int|null $reactionType
     *
     * @return void
     */
    private function recomputeCounter(string $table, string $modelClass, string $column, ?int $reactionType): void
    {
        [$condition, $bindings] = $this->conditionFor($modelClass, $reactionType);

        DB::statement(
            sprintf(
                'UPDATE `%s` t
                 LEFT JOIN (
                     SELECT reactable_id, COUNT(*) AS c
                     FROM reactions
                     WHERE reactable_type = ?%s
                     GROUP BY reactable_id
                 ) r ON r.reactable_id = t.id
                 SET t.`%s` = COALESCE(r.c, 0)',
                $table,
                $condition,
                $column
            ),
            $bindings
        );
    }

    /**
     * Returns the reactable-type condition and bindings for a counter column.
     *
     * @param string   $modelClass
     * @param int|null $reactionType
     *
     * @return array
     */
    private function conditionFor(string $modelClass, ?int $reactionType): array
    {
        if ($reactionType === null) {
            return ['', [$modelClass]];
        }

        return [' AND reaction_type = ?', [$modelClass, $reactionType]];
    }
}
