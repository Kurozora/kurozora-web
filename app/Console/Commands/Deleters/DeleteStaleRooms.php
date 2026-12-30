<?php

namespace App\Console\Commands\Deleters;

use App\Models\Post;
use App\Models\Room;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class DeleteStaleRooms extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:stale_rooms {--dry-run : Count what would be deleted without deleting it}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deletes rooms nobody used in a while and ends the ones posts link to.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $deletedCount = 0;
        $endedCount = 0;

        Room::stale()->chunkById(500, function (Collection $rooms) use ($isDryRun, &$deletedCount, &$endedCount) {
            $links = $rooms->map(fn (Room $room) => route('rooms.details', $room));
            $linkedIDs = Post::whereIn('last_link', $links)
                ->pluck('last_link')
                ->map(fn (string $link) => Room::publicIDFromLink($link));
            [$linkedRooms, $unlinkedRooms] = $rooms->partition(fn (Room $room) => $linkedIDs->contains($room->public_id));
            $openRooms = $linkedRooms->whereNull('ended_at');

            $deletedCount += $unlinkedRooms->count();
            $endedCount += $openRooms->count();

            if (!$isDryRun) {
                Room::whereKey($unlinkedRooms->modelKeys())->delete();
                Room::whereKey($openRooms->modelKeys())->update(['ended_at' => now()]);
            }
        });

        $this->comment($isDryRun
            ? "🧪 DRY-RUN: would delete $deletedCount and end $endedCount rooms."
            : "Deleted $deletedCount and ended $endedCount rooms.");

        return Command::SUCCESS;
    }
}
