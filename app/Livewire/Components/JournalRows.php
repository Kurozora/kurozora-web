<?php

namespace App\Livewire\Components;

use App\Support\Journal\JournalArrangement;
use App\Support\Journal\JournalDay;
use App\Support\Journal\JournalEntry;
use App\Support\Journal\JournalPresenter;
use App\Support\Journal\JournalReading;
use App\Support\Journal\JournalTimelineScale;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class JournalRows extends Component
{
    /**
     * The number of rows of the list and the graph loaded at a time.
     *
     * @var int
     */
    const int ROWS_PER_PAGE = 30;

    /**
     * The number of anime of the timeline and of the viewings logged without a date loaded at a time.
     *
     * @var int
     */
    const int ANIME_PER_PAGE = 25;

    /**
     * The view mode the rows are shown in.
     *
     * @var string $viewMode
     */
    #[Locked]
    public string $viewMode;

    /**
     * The page of rows loaded last.
     *
     * @var int $page
     */
    #[Locked]
    public int $page = 1;

    /**
     * Prepare the component.
     *
     * @param string $viewMode
     *
     * @return void
     */
    public function mount(string $viewMode): void
    {
        $this->viewMode = $viewMode;
    }

    /**
     * Ensures every request comes from a signed-in user.
     *
     * @return void
     */
    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
    }

    /**
     * Loads the next page of rows.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->page++;
    }

    /**
     * The arrangement of the user's viewings.
     *
     * @return JournalArrangement
     */
    #[Computed]
    public function arrangement(): JournalArrangement
    {
        return JournalArrangement::current();
    }

    /**
     * The scale of the timeline.
     *
     * @return JournalTimelineScale
     */
    #[Computed]
    public function scale(): JournalTimelineScale
    {
        return $this->arrangement->timelineScale();
    }

    /**
     * The rows of the page loaded last.
     *
     * @return array{items: array, presenter: JournalPresenter, hasMorePages: bool}
     */
    #[Computed]
    public function rows(): array
    {
        return match ($this->viewMode) {
            'graph' => $this->graphRows(),
            'timeline' => $this->timelineRows(),
            'undated' => $this->entries($this->arrangement->undatedEntries),
            'reading' => $this->readingRows(),
            default => $this->listRows(),
        };
    }

    /**
     * Returns the day headings and entries of a page of the list.
     *
     * @return array{items: array<int, JournalDay|JournalEntry>, presenter: JournalPresenter, hasMorePages: bool}
     */
    protected function listRows(): array
    {
        $rows = [];
        foreach ($this->arrangement->days as $day) {
            foreach ($day->entries as $entry) {
                $rows[] = [$day, $entry];
            }
        }

        $offset = ($this->page - 1) * self::ROWS_PER_PAGE;
        $previousDay = $offset > 0 ? ($rows[$offset - 1][0] ?? null) : null;
        $items = [];
        $entries = [];

        foreach (array_slice($rows, $offset, self::ROWS_PER_PAGE) as [$day, $entry]) {
            // A day continuing from the previous page keeps its heading there.
            if ($day !== $previousDay) {
                $items[] = $day;
                $previousDay = $day;
            }

            $items[] = $entry;
            $entries[] = $entry;
        }

        return [
            'items' => $items,
            'presenter' => new JournalPresenter($this->arrangement, $entries, false),
            'hasMorePages' => $offset + self::ROWS_PER_PAGE < count($rows),
        ];
    }

    /**
     * The days and manga of the reading journal on the current page.
     *
     * @return array
     */
    protected function readingRows(): array
    {
        $rows = [];

        foreach (JournalReading::current()->days as $day) {
            foreach ($day['entries'] as $entry) {
                $rows[] = [$day, $entry];
            }
        }

        $offset = ($this->page - 1) * self::ROWS_PER_PAGE;
        $previousDayKey = $offset > 0 ? ($rows[$offset - 1][0]['key'] ?? null) : null;
        $items = [];
        $entries = [];

        foreach (array_slice($rows, $offset, self::ROWS_PER_PAGE) as [$day, $entry]) {
            // A day continuing from the previous page keeps its heading there.
            if ($day['key'] !== $previousDayKey) {
                $items[] = ['day' => $day['date']];
                $previousDayKey = $day['key'];
            }

            $items[] = ['entry' => $entry];
            $entries[] = $entry;
        }

        return [
            'items' => $items,
            'mangas' => JournalReading::mangas($entries),
            'hasMorePages' => $offset + self::ROWS_PER_PAGE < count($rows),
        ];
    }

    /**
     * Returns the indexes of the graph rows of a page of the graph.
     *
     * @return array{items: int[], presenter: JournalPresenter, hasMorePages: bool}
     */
    protected function graphRows(): array
    {
        $graphRows = $this->arrangement->graphRows;
        $sessionIndexes = array_keys(array_filter($graphRows, fn ($row) => $row instanceof JournalEntry));
        $offset = ($this->page - 1) * self::ROWS_PER_PAGE;
        $pageIndexes = array_slice($sessionIndexes, $offset, self::ROWS_PER_PAGE);
        $items = [];

        if (!empty($pageIndexes)) {
            // A day's heading belongs to the page holding the day's first session.
            $firstIndex = ($graphRows[$pageIndexes[0] - 1] ?? null) instanceof JournalDay ? $pageIndexes[0] - 1 : $pageIndexes[0];
            $items = range($firstIndex, end($pageIndexes));
        }

        return [
            'items' => $items,
            'presenter' => new JournalPresenter($this->arrangement, array_map(fn (int $index) => $graphRows[$index], $pageIndexes), false),
            'hasMorePages' => $offset + self::ROWS_PER_PAGE < count($sessionIndexes),
        ];
    }

    /**
     * Returns the rows and entries of a page of the timeline.
     *
     * @return array{items: array, entries: JournalEntry[], presenter: JournalPresenter, hasMorePages: bool}
     */
    protected function timelineRows(): array
    {
        $timelineRows = $this->arrangement->timelineRows();
        $offset = ($this->page - 1) * self::ANIME_PER_PAGE;
        $items = array_slice($timelineRows, $offset, self::ANIME_PER_PAGE);
        $entries = array_map(fn (array $row) => $this->arrangement->timelineEntry($row), $items);

        return [
            'items' => $items,
            'entries' => $entries,
            'presenter' => new JournalPresenter($this->arrangement, $entries, false),
            'hasMorePages' => $offset + self::ANIME_PER_PAGE < count($timelineRows),
        ];
    }

    /**
     * Returns a page of the given entries.
     *
     * @param JournalEntry[] $entries
     *
     * @return array{items: JournalEntry[], presenter: JournalPresenter, hasMorePages: bool}
     */
    protected function entries(array $entries): array
    {
        $offset = ($this->page - 1) * self::ANIME_PER_PAGE;
        $items = array_slice($entries, $offset, self::ANIME_PER_PAGE);

        return [
            'items' => $items,
            'presenter' => new JournalPresenter($this->arrangement, $items, false),
            'hasMorePages' => $offset + self::ANIME_PER_PAGE < count($entries),
        ];
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view(match ($this->viewMode) {
            'graph' => 'livewire.components.journal-rows.graph',
            'timeline' => 'livewire.components.journal-rows.timeline',
            'reading' => 'livewire.components.journal-rows.reading',
            default => 'livewire.components.journal-rows.list',
        });
    }
}
