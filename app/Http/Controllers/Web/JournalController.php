<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetJournalDayRequest;
use App\Http\Requests\GetJournalEpisodesRequest;
use App\Http\Requests\GetJournalRequest;
use App\Support\Journal\JournalArrangement;
use App\Support\Journal\JournalDay;
use App\Support\Journal\JournalEntry;
use App\Support\Journal\JournalPresenter;
use App\Support\Journal\JournalReading;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class JournalController extends Controller
{
    /**
     * The view modes of the Journal.
     *
     * @var string[]
     */
    const array VIEW_MODES = ['list', 'graph', 'timeline', 'calendar', 'reading'];

    /**
     * Show the user's Journal.
     *
     * @param GetJournalRequest $request
     *
     * @return Application|Factory|View
     */
    public function index(GetJournalRequest $request): Application|Factory|View
    {
        $data = $request->validated();
        $savedViewMode = $request->cookie('journal_view');
        $viewMode = $data['view'] ?? (in_array($savedViewMode, self::VIEW_MODES) ? $savedViewMode : 'list');
        // The reading journal doesn't need the arrangement of the user's viewings.
        $arrangement = $viewMode === 'reading' ? null : JournalArrangement::current();

        return view('journal.index', [
            'viewMode' => $viewMode,
            'arrangement' => $arrangement,
            'isEmpty' => $arrangement === null ? empty(JournalReading::current()->days) : empty($arrangement->days),
        ] + ($viewMode === 'calendar' ? $this->calendar($arrangement, $data['month'] ?? null) : []));
    }

    /**
     * Show the viewings the user logged without a date.
     *
     * @return Application|Factory|View
     */
    public function undated(): Application|Factory|View
    {
        return view('journal.undated', [
            'isEmpty' => empty(JournalArrangement::current()->undatedEntries),
        ]);
    }

    /**
     * Show the entries of a day of the calendar.
     *
     * @param GetJournalDayRequest $request
     *
     * @return Application|Factory|View
     */
    public function day(GetJournalDayRequest $request): Application|Factory|View
    {
        $arrangement = JournalArrangement::current();
        $day = array_find($arrangement->days, fn (JournalDay $day) => $day->key === $request->validated('date'));

        abort_if($day === null, 404);

        return view('journal.day', [
            'day' => $day,
            'presenter' => new JournalPresenter($arrangement, $day->entries, false),
        ]);
    }

    /**
     * Show the episodes of an entry of the Journal.
     *
     * @param GetJournalEpisodesRequest $request
     *
     * @return Application|Factory|View
     */
    public function episodes(GetJournalEpisodesRequest $request): Application|Factory|View
    {
        $data = $request->validated();
        $viewMode = $data['view'];
        $arrangement = JournalArrangement::current();
        $isEntry = fn ($row) => $row instanceof JournalEntry && $row->key() === $data['entry'];
        $graphIndex = null;
        $scale = null;
        $series = null;

        switch ($viewMode) {
            case 'graph':
                $graphIndex = array_find_key($arrangement->graphRows, $isEntry);
                $entry = $graphIndex === null ? null : $arrangement->graphRows[$graphIndex];
                break;
            case 'timeline':
                $entry = null;
                foreach ($arrangement->timelineRows() as $row) {
                    $timelineEntry = $arrangement->timelineEntry($row);

                    if ($isEntry($timelineEntry)) {
                        $entry = $timelineEntry;
                        $series = $row['series'];
                        break;
                    }
                }

                $scale = $arrangement->timelineScale();
                break;
            case 'undated':
                $entry = array_find($arrangement->undatedEntries, $isEntry);
                break;
            default:
                $entry = null;
                foreach ($arrangement->days as $day) {
                    $entry ??= array_find($day->entries, $isEntry);
                }
        }

        abort_if($entry === null, 404);

        return view('journal.episodes', [
            'viewMode' => $viewMode,
            'entry' => $entry,
            'arrangement' => $arrangement,
            'graphIndex' => $graphIndex,
            'scale' => $scale,
            'series' => $series,
            'presenter' => new JournalPresenter($arrangement, [$entry]),
        ]);
    }

    /**
     * Returns the data of a month of the calendar.
     *
     * @param JournalArrangement $arrangement
     * @param string|null        $month
     *
     * @return array
     */
    protected function calendar(JournalArrangement $arrangement, ?string $month): array
    {
        $timezone = $arrangement->timezone;
        $currentMonth = CarbonImmutable::now($timezone)->startOfMonth();
        $oldestMonth = (end($arrangement->days) ?: null)?->date->startOfMonth() ?? $currentMonth;
        $latestMonth = ($arrangement->days[0] ?? null)?->date->startOfMonth() ?? $currentMonth;
        $shownMonth = $month ? CarbonImmutable::createFromFormat('Y-m-d', $month . '-01', $timezone)->startOfDay() : $latestMonth;
        $shownMonth = $shownMonth->max($oldestMonth)->min($currentMonth);
        $monthPrefix = $shownMonth->format('Y-m');
        $monthDays = array_values(array_filter($arrangement->days, fn (JournalDay $day) => str_starts_with($day->key, $monthPrefix)));
        $selectedDay = $monthDays[0] ?? null;
        $selectedKey = $selectedDay?->key ?? ($shownMonth->isSameMonth($currentMonth) ? CarbonImmutable::now($timezone)->toDateString() : $shownMonth->toDateString());

        // The grid starts on the first day of the locale's week.
        $firstWeekday = $shownMonth->locale(app()->getLocale())->startOfWeek()->dayOfWeek;
        $gridStart = $shownMonth->subDays(($shownMonth->dayOfWeek - $firstWeekday + 7) % 7);
        $weekCount = (int) ceil(($gridStart->diffInDays($shownMonth) + $shownMonth->daysInMonth) / 7);
        $posterEntries = array_merge(...array_map(fn (JournalDay $day) => array_slice($day->entries, 0, 2), $monthDays));

        return [
            'month' => $shownMonth,
            'monthDays' => collect($monthDays)->keyBy('key'),
            'monthViewings' => array_merge(...array_map(fn (JournalDay $day) => $day->viewings(), $monthDays)),
            'selectedDay' => $selectedDay,
            'selectedKey' => $selectedKey,
            'gridStart' => $gridStart,
            'weekCount' => $weekCount,
            'previousMonth' => $shownMonth->greaterThan($oldestMonth) ? $shownMonth->subMonth() : null,
            'nextMonth' => $shownMonth->lessThan($currentMonth) ? $shownMonth->addMonth() : null,
            'presenter' => new JournalPresenter($arrangement, array_merge($posterEntries, $selectedDay?->entries ?? []), false),
        ];
    }
}
