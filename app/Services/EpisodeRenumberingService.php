<?php

namespace App\Services;

use App\Models\Episode;
use App\Models\Season;
use App\Models\User;
use App\Observers\ContributionObserver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EpisodeRenumberingService
{
    /**
     * Numbers the episodes in the order they have now.
     *
     * @var string
     */
    const string CURRENT_ORDER = 'number';

    /**
     * Numbers the episodes in the order they aired.
     *
     * @var string
     */
    const string AIRED_ORDER = 'aired';

    /**
     * The amount added to an episode's number while its season is renumbered.
     *
     * @var int
     */
    const int TEMPORARY_OFFSET = 1000000;

    /**
     * The episodes whose numbers renumbering the season serially would change.
     *
     * @param Season $season
     * @param string $order
     * @param bool   $isNumberingOverall Whether the overall numbers continue from the earlier seasons.
     *
     * @return Collection Each changed episode with its old and new numbers.
     */
    public function plan(Season $season, string $order, bool $isNumberingOverall): Collection
    {
        if (!in_array($order, [self::CURRENT_ORDER, self::AIRED_ORDER], true)) {
            throw new InvalidArgumentException('Unknown order ' . $order . '.');
        }

        $episodes = Episode::withoutGlobalScopes()
            ->with('translation')
            ->where('season_id', '=', $season->id)
            ->whereNull('deleted_at')
            ->get()
            ->sortBy(fn (Episode $episode) => $order === self::AIRED_ORDER
                ? [$episode->getRawOriginal('started_at') === null ? 1 : 0, (string) $episode->getRawOriginal('started_at'), $episode->number]
                : [$episode->number, $episode->id])
            ->values();
        $firstOverallNumber = $this->overallNumberBefore($season) + 1;

        return $episodes
            ->map(fn (Episode $episode, int $index) => [
                'episode' => $episode,
                'oldNumber' => $episode->number,
                'newNumber' => $index + 1,
                'oldNumberTotal' => $episode->number_total,
                'newNumberTotal' => $isNumberingOverall ? $firstOverallNumber + $index : $episode->number_total,
            ])
            ->filter(fn (array $change) => $change['oldNumber'] !== $change['newNumber'] || $change['oldNumberTotal'] !== $change['newNumberTotal'])
            ->values();
    }

    /**
     * Renumber the season's episodes serially and record each change.
     *
     * @param Season $season
     * @param User   $editor
     * @param string $order
     * @param bool   $isNumberingOverall
     * @param string $note
     *
     * @return int The number of episodes renumbered.
     * @throws AuthorizationException
     */
    public function renumber(Season $season, User $editor, string $order, bool $isNumberingOverall, string $note): int
    {
        if (!$editor->can('edit-catalog')) {
            throw new AuthorizationException(__('You can’t do this.'));
        }

        return DB::transaction(function () use ($season, $editor, $order, $isNumberingOverall, $note) {
            Episode::withoutGlobalScopes()->where('season_id', '=', $season->id)->lockForUpdate()->get(['id']);
            $changes = $this->plan($season, $order, $isNumberingOverall);
            $renumberedIDs = $changes->filter(fn (array $change) => $change['oldNumber'] !== $change['newNumber'])->map(fn (array $change) => $change['episode']->id)->all();

            // Each season holds a number once.
            if (!empty($renumberedIDs)) {
                Episode::withoutGlobalScopes()
                    ->whereKey($renumberedIDs)
                    ->update(['number' => DB::raw('number + ' . self::TEMPORARY_OFFSET)]);
            }

            $contributionService = app(ContributionService::class);

            foreach ($changes as $change) {
                $episode = $change['episode'];
                $episode->forceFill(['number' => $change['newNumber'], 'number_total' => $change['newNumberTotal']]);
                ContributionObserver::withoutRecording(fn () => $episode->save());
                $contributionService->recordApplied($episode, [
                    'number' => [$change['oldNumber'], $change['newNumber']],
                    'number_total' => [$change['oldNumberTotal'], $change['newNumberTotal']],
                ], $editor)?->update(['note' => $note]);
            }

            return $changes->count();
        });
    }

    /**
     * The highest overall number among the anime's earlier seasons.
     *
     * @param Season $season
     *
     * @return int
     */
    private function overallNumberBefore(Season $season): int
    {
        return (int) Episode::withoutGlobalScopes()
            ->whereIn('season_id', Season::withoutGlobalScopes()
                ->where('anime_id', '=', $season->anime_id)
                ->where('number', '<', $season->number)
                ->whereNull('deleted_at')
                ->select('id'))
            ->whereNull('deleted_at')
            ->max('number_total');
    }
}
