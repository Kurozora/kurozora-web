<?php

namespace App\Console\Commands\Deleters;

use App\Models\ContributionChange;
use App\Models\Media;
use App\Support\Media\ImageTransformingFileAdder;
use Illuminate\Console\Command;

class DeleteStaleStagedImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:stale_staged_images {--dry-run : List what would be deleted without deleting it}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deletes images staged for a suggested change that no longer waits for review.';

    /**
     * The minutes a staged image is kept before it can be deleted.
     *
     * @var int
     */
    const int KEPT_MINUTES = 60;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $stagedImages = Media::where('collection_name', 'like', ImageTransformingFileAdder::STAGED_PREFIX . '%')
            ->where('created_at', '<', now()->subMinutes(self::KEPT_MINUTES))
            ->get(['id', 'uuid', 'model_type', 'model_id', 'collection_name', 'file_name', 'disk', 'conversions_disk', 'custom_properties', 'generated_conversions', 'responsive_images', 'manipulations']);
        $waitingUUIDs = ContributionChange::awaitingReview()
            ->where('field', 'like', 'media.%')
            ->pluck('new_value')
            ->map(fn (mixed $value) => is_array($value) ? ($value['uuid'] ?? null) : (is_string($value) ? $value : null))
            ->filter()
            ->flip();
        $staleImages = $stagedImages->reject(fn (Media $media) => $waitingUUIDs->has($media->uuid));

        foreach ($staleImages as $media) {
            $this->line(class_basename($media->model_type) . ' ' . $media->model_id . ': ' . $media->collection_name . ' ' . $media->uuid);
        }

        if (!$isDryRun) {
            $staleImages->each->delete();
        }

        $this->comment(($isDryRun ? '🧪 DRY-RUN: would delete ' : 'Deleted ') . trans_choice('{0} no staged images|{1} 1 staged image|[2,*] :count staged images', $staleImages->count()) . '.');

        return Command::SUCCESS;
    }
}
