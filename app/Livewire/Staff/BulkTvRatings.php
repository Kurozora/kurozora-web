<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\TvRating;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use App\Services\TitleBulkUpdater;
use App\Support\EntryPresentation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Throwable;

class BulkTvRatings extends Component
{
    /**
     * The most titles the filters list.
     *
     * @var int
     */
    const int MATCH_LIMIT = 500;

    /**
     * The most titles one update changes.
     *
     * @var int
     */
    const int UPDATE_LIMIT = 1000;

    /**
     * The kind of titles.
     *
     * @var string $kind
     */
    public string $kind = 'anime';

    /**
     * The search for titles by name.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * The year the titles started in.
     *
     * @var string $year
     */
    public string $year = '';

    /**
     * Whether the titles are NSFW, or empty for any.
     *
     * @var string $nsfw
     */
    public string $nsfw = '';

    /**
     * The TV rating the titles have now, or empty for any.
     *
     * @var string $currentTvRating
     */
    public string $currentTvRating = '';

    /**
     * The IDs of the picked titles.
     *
     * @var array $pickedIDs
     */
    public array $pickedIDs = [];

    /**
     * The TV rating the picked titles get.
     *
     * @var string $tvRating
     */
    public string $tvRating = '';

    /**
     * Why the TV rating changes.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);
    }

    /**
     * The TV ratings keyed by ID.
     *
     * @return array
     */
    #[Computed]
    public function tvRatings(): array
    {
        return collect(TvRating::getInstances())
            ->mapWithKeys(fn (TvRating $tvRating) => [$tvRating->value => $tvRating->fullName(' · ')])
            ->all();
    }

    /**
     * Whether a filter is set.
     *
     * @return bool
     */
    #[Computed]
    public function isFiltered(): bool
    {
        return mb_strlen(trim($this->search)) >= 2 || $this->year !== '' || $this->nsfw !== '' || $this->currentTvRating !== '';
    }

    /**
     * The titles matching the filters.
     *
     * @return Collection
     */
    #[Computed]
    public function matches(): Collection
    {
        if (!$this->isFiltered) {
            return new Collection;
        }

        $modelClass = $this->modelClass();
        $model = new $modelClass;
        $search = trim($this->search);
        $query = $modelClass::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->select($model->qualifyColumn('*'))
            ->whereNull($model->qualifyColumn('deleted_at'));

        if (mb_strlen($search) >= 2) {
            EntryPresentation::whereNameMatches($query, $search, ['original_title'], ['title']);
        } else {
            $query->orderByDesc($model->qualifyColumn('view_count'));
        }

        if (preg_match('/^\d{4}$/', $this->year) === 1) {
            $query->whereYear($model->qualifyColumn($this->dateColumn()), (int) $this->year);
        }

        if ($this->nsfw !== '') {
            $query->where($model->qualifyColumn('is_nsfw'), '=', $this->nsfw === '1');
        }

        if ($this->currentTvRating !== '') {
            $query->where($model->qualifyColumn('tv_rating_id'), '=', (int) $this->currentTvRating);
        }

        return $query->limit(self::MATCH_LIMIT)->get();
    }

    /**
     * Start over with another kind.
     *
     * @return void
     */
    public function updatedKind(): void
    {
        if (!in_array($this->kind, ['anime', 'manga', 'games'], true)) {
            $this->kind = 'anime';
        }

        $this->pickedIDs = [];
        $this->resetErrorBag();
    }

    /**
     * Pick every title the filters list.
     *
     * @return void
     */
    public function pickAllShown(): void
    {
        $this->pickedIDs = collect($this->pickedIDs)
            ->merge($this->matches->modelKeys())
            ->map(fn (mixed $id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Unpick every title.
     *
     * @return void
     */
    public function clearPicks(): void
    {
        $this->pickedIDs = [];
    }

    /**
     * Give the picked titles the TV rating.
     *
     * @param TitleBulkUpdater $titleBulkUpdater
     *
     * @return void
     * @throws Throwable
     */
    public function apply(TitleBulkUpdater $titleBulkUpdater): void
    {
        $this->resetErrorBag();

        try {
            $data = Validator::make([
                'pickedIDs' => $this->pickedIDs,
                'tvRating' => $this->tvRating,
                'note' => trim($this->note),
            ], [
                'pickedIDs' => ['bail', 'required', 'array', 'max:' . self::UPDATE_LIMIT],
                'pickedIDs.*' => ['integer'],
                'tvRating' => ['bail', 'required', Rule::in(array_map('strval', TvRating::getValues()))],
                'note' => ['bail', 'required', 'string', 'max:1000'],
            ], [
                'pickedIDs.required' => __('Pick at least one title.'),
                'pickedIDs.max' => __('Pick at most :x titles at a time.', ['x' => self::UPDATE_LIMIT]),
                'tvRating.required' => __('Pick the TV rating they get.'),
                'note.required' => __('Add a note saying why.'),
            ])->validate();

            $count = $titleBulkUpdater->update($this->modelClass(), collect($data['pickedIDs'])->map(fn (mixed $id) => (int) $id), ['tv_rating_id' => (int) $data['tvRating']], auth()->user(), $data['note']);
        } catch (ValidationException $exception) {
            $this->addError('apply', collect($exception->errors())->flatten()->first());
            return;
        } catch (AuthorizationException $exception) {
            $this->addError('apply', $exception->getMessage());
            return;
        }

        session()->flash('success', trans_choice('{0} Every picked title already had that TV rating.|{1} 1 title got the new TV rating.|[2,*] :count titles got the new TV rating.', $count));
        $this->redirectRoute('staff.tv-ratings', navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.bulk-tv-ratings', [
            'yearOf' => fn (Model $title) => $title->getAttribute($this->dateColumn())?->format('Y'),
        ]);
    }

    /**
     * The model of the picked kind.
     *
     * @return string
     */
    private function modelClass(): string
    {
        return match ($this->kind) {
            'manga' => Manga::class,
            'games' => Game::class,
            default => Anime::class,
        };
    }

    /**
     * The column of the date the titles start on.
     *
     * @return string
     */
    private function dateColumn(): string
    {
        return $this->kind === 'games' ? 'published_at' : 'started_at';
    }
}
