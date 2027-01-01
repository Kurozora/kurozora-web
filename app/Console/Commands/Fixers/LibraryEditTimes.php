<?php

namespace App\Console\Commands\Fixers;

use App\Models\UserLibrary;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Telescope\Telescope;
use Pulse;

class LibraryEditTimes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:library_edit_times
                            {--dry-run : Show how many entries would change without writing anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Record the last change of library entries from before edit times were kept.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        $isDryRun = (bool) $this->option('dry-run');
        $chunkSize = 2000;
        $fixedCount = 0;
        $editTimes = "JSON_OBJECT('" . UserLibrary::REMOVAL . "', CAST(UNIX_TIMESTAMP(updated_at) * 1000 AS UNSIGNED))";

        UserLibrary::withoutGlobalScopes()
            ->select('id')
            ->whereNull('edit_times')
            ->chunkById($chunkSize, function (Collection $entries) use ($isDryRun, $editTimes, &$fixedCount) {
                if ($isDryRun) {
                    $fixedCount += $entries->count();
                    return;
                }

                // Eloquent would change `updated_at` and make every device sync again.
                $fixedCount += DB::table(UserLibrary::TABLE_NAME)
                    ->whereIn('id', $entries->modelKeys())
                    ->whereNull('edit_times')
                    ->update(['edit_times' => DB::raw($editTimes)]);

                $this->info('Fixed library entries up to ID ' . $entries->last()->id);
            });

        $this->info(($isDryRun ? 'Would fix ' : 'Fixed ') . $fixedCount . ' library entries');

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }
}
