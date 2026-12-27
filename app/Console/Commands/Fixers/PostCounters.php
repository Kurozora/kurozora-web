<?php

namespace App\Console\Commands\Fixers;

use DB;
use Illuminate\Console\Command;
use Laravel\Telescope\Telescope;
use Pulse;

class PostCounters extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:post_counters';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfills posts.replies_count and reposts_count from source tables';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        $this->info('Backfilling replies_count…');
        DB::statement('
            UPDATE posts fm
            LEFT JOIN (
                SELECT parent_post_id, COUNT(*) AS c
                FROM posts
                WHERE is_reply = 1 AND parent_post_id IS NOT NULL
                GROUP BY parent_post_id
            ) r ON r.parent_post_id = fm.id
            SET fm.replies_count = COALESCE(r.c, 0)
        ');

        $this->info('Backfilling reposts_count…');
        DB::statement('
            UPDATE posts fm
            LEFT JOIN (
                SELECT parent_post_id, COUNT(*) AS c
                FROM posts
                WHERE is_repost = 1 AND parent_post_id IS NOT NULL
                GROUP BY parent_post_id
            ) s ON s.parent_post_id = fm.id
            SET fm.reposts_count = COALESCE(s.c, 0)
        ');

        Pulse::startRecording();
        Telescope::startRecording();

        $this->info('Done.');

        return Command::SUCCESS;
    }
}
