<?php

namespace App\View\Components\Episode;

use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Models\Episode;
use App\Models\UserWatchedEpisode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class ViewingsSection extends Component
{
    /**
     * The signed-in user's viewings of the episode, newest first.
     *
     * @var Collection $viewings
     */
    public Collection $viewings;

    /**
     * Create a new component instance.
     *
     * @param Episode $episode
     */
    public function __construct(Episode $episode)
    {
        $viewings = auth()->user()
            ->userWatchedEpisodes()
            ->completed()
            ->where('episode_id', '=', $episode->id)
            ->get();
        $datedViewings = $viewings->filter(fn (UserWatchedEpisode $viewing) => !$viewing->date_precision->is(ViewingDatePrecision::Unknown));
        $undatedViewings = $viewings->diff($datedViewings);

        // The first watch is only known when every viewing has a date.
        $firstViewingID = $undatedViewings->isEmpty() && $viewings->count() > 1
            ? $datedViewings->sortBy('completed_at')->first()?->id
            : null;

        $this->viewings = $datedViewings->sortByDesc('completed_at')
            ->concat($undatedViewings)
            ->map(function (UserWatchedEpisode $viewing) use ($firstViewingID) {
                $key = encrypt($viewing->id);

                return [
                    'key' => $key,
                    'date' => $this->dateLabel($viewing),
                    'details' => $this->detailsLabel($viewing, $firstViewingID),
                    'edit' => $this->editableValues($viewing, $key),
                ];
            })
            ->values();
    }

    /**
     * Returns the values the edit form starts with.
     *
     * @param UserWatchedEpisode $viewing
     * @param string             $key
     *
     * @return array
     */
    protected function editableValues(UserWatchedEpisode $viewing, string $key): array
    {
        return match ($viewing->date_precision->value) {
            ViewingDatePrecision::Unknown => ['viewing' => $key, 'when' => 'unknown', 'date' => '', 'time' => ''],
            ViewingDatePrecision::Day => ['viewing' => $key, 'when' => 'date', 'date' => $viewing->completed_at->toDateString(), 'time' => ''],
            default => [
                'viewing' => $key,
                'when' => 'date',
                'date' => $viewing->completed_at->inUserTimezone()->toDateString(),
                'time' => $viewing->completed_at->inUserTimezone()->format('H:i'),
            ],
        };
    }

    /**
     * Returns the date of the viewing as shown to the user.
     *
     * @param UserWatchedEpisode $viewing
     *
     * @return string
     */
    protected function dateLabel(UserWatchedEpisode $viewing): string
    {
        return match ($viewing->date_precision->value) {
            ViewingDatePrecision::Unknown => __('Date unknown'),
            ViewingDatePrecision::Day => $viewing->completed_at->toFormattedDateString(),
            default => __(':date at :time', [
                'date' => $viewing->completed_at->inUserTimezone()->toFormattedDateString(),
                'time' => $viewing->completed_at->inUserTimezone()->format('g:i A'),
            ]),
        };
    }

    /**
     * Returns the order and source of the viewing as shown to the user.
     *
     * @param UserWatchedEpisode $viewing
     * @param int|null           $firstViewingID
     *
     * @return string|null
     */
    protected function detailsLabel(UserWatchedEpisode $viewing, ?int $firstViewingID): ?string
    {
        $role = match (true) {
            $firstViewingID === null => null,
            $firstViewingID === $viewing->id => __('First watch'),
            default => __('Rewatch'),
        };
        $source = match ($viewing->source->value) {
            ViewingSource::Manual => __('Marked on Kurozora'),
            ViewingSource::Scrobble => __('Scrobbled while streaming'),
            ViewingSource::Import => __('Imported'),
            default => null,
        };

        return collect([$role, $source])->filter()->join(' · ') ?: null;
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.episode.viewings-section');
    }
}
