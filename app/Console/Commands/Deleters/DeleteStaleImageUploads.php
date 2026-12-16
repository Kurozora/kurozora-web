<?php

namespace App\Console\Commands\Deleters;

use App\Support\Media\EditImageUploads;
use Illuminate\Console\Command;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

class DeleteStaleImageUploads extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:stale_image_uploads {--dry-run : List what would be deleted without deleting it}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deletes uploaded files that weren’t sent within an hour.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $storage = FileUploadConfiguration::storage();
        $oldestTime = now()->subMinutes(EditImageUploads::LIFETIME_MINUTES)->getTimestamp();
        $staleFiles = collect($storage->files(FileUploadConfiguration::path()))
            ->filter(fn (string $path) => $storage->lastModified($path) < $oldestTime)
            ->values();

        foreach ($staleFiles as $path) {
            $this->line($path);
        }

        if (!$isDryRun) {
            $storage->delete($staleFiles->all());
        }

        $this->comment(($isDryRun ? '🧪 DRY-RUN: would delete ' : 'Deleted ') . trans_choice('{0} no uploaded files|{1} 1 uploaded file|[2,*] :count uploaded files', $staleFiles->count()) . '.');

        return Command::SUCCESS;
    }
}
