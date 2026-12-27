<?php

namespace App\Console\Commands\Calculators;

use App\Models\Post;
use DB;
use Illuminate\Console\Command;
use Laravel\Telescope\Telescope;
use Pulse;

class CalculatePostRanking extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'calculate:post_ranking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculates the ranking score of recent posts.';

    /**
     * Weight applied to the heart count.
     */
    private const float HEART_WEIGHT = 1.0;

    /**
     * Weight applied to the reply count.
     */
    private const float REPLY_WEIGHT = 2.0;

    /**
     * Weight applied to the repost count.
     */
    private const float REPOST_WEIGHT = 4.0;

    /**
     * Half-life of the score in hours.
     */
    private const float DECAY_HALF_LIFE_HOURS = 24.0;

    /**
     * Window of posts eligible for re-scoring, in days.
     */
    private const int ACTIVITY_WINDOW_DAYS = 14;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        $cutoff = now()->subDays(self::ACTIVITY_WINDOW_DAYS);
        $postsTable = Post::TABLE_NAME;

        $sql = sprintf(
            'UPDATE `%s` fm
             LEFT JOIN (
                 SELECT parent_post_id, COUNT(*) AS c
                 FROM `%s`
                 WHERE is_reply = 1
                 GROUP BY parent_post_id
             ) replies ON replies.parent_post_id = fm.id
             LEFT JOIN (
                 SELECT parent_post_id, COUNT(*) AS c
                 FROM `%s`
                 WHERE is_repost = 1
                 GROUP BY parent_post_id
             ) reposts ON reposts.parent_post_id = fm.id
             SET fm.ranking_score = (
                 ? * fm.hearts_count
                 + ? * COALESCE(replies.c, 0)
                 + ? * COALESCE(reposts.c, 0)
             ) * EXP(-GREATEST(0, TIMESTAMPDIFF(SECOND, fm.created_at, NOW()) / 3600.0) / ?)
             WHERE fm.created_at >= ?',
            $postsTable,
            $postsTable,
            $postsTable
        );

        $affected = DB::affectingStatement($sql, [
            self::HEART_WEIGHT,
            self::REPLY_WEIGHT,
            self::REPOST_WEIGHT,
            self::DECAY_HALF_LIFE_HOURS,
            $cutoff,
        ]);

        $this->info('Calculated ranking for ' . $affected . ' posts.');

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }
}
