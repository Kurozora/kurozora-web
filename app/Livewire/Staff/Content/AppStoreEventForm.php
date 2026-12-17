<?php

namespace App\Livewire\Staff\Content;

use App\Enums\StaffActionKind;
use App\Jobs\CreateAppStoreAnimeEvent;
use App\Models\Anime;
use App\Models\StaffAction;
use App\Services\AppStoreAnimeEventService;
use App\Support\StaffSubjectSearch;
use Carbon\Carbon;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class AppStoreEventForm extends Component
{
    /**
     * The values of the event.
     *
     * @var array $values
     */
    public array $values = [
        'anime_id' => '',
        'badge' => 'PREMIERE',
        'name' => '',
        'short_description' => '',
        'long_description' => '',
        'starts_at' => '',
        'ends_at' => '',
        'publishes_at' => '',
        'deep_link' => '',
        'is_purchase_required' => false,
        'priority' => 'NORMAL',
        'locales' => CreateAppStoreAnimeEvent::LOCALES,
        'is_submitted' => false,
    ];

    /**
     * The search for the anime.
     *
     * @var string $animeSearch
     */
    public string $animeSearch = '';

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('manage-store'), 403);
    }

    /**
     * The anime matching the search.
     *
     * @return array
     */
    #[Computed]
    public function animeMatches(): array
    {
        return StaffSubjectSearch::matches(Anime::class, $this->animeSearch);
    }

    /**
     * The anime picked.
     *
     * @return Anime|null
     */
    #[Computed]
    public function anime(): ?Anime
    {
        return $this->values['anime_id'] === '' ? null : Anime::withoutGlobalScopes()->find((int) $this->values['anime_id']);
    }

    /**
     * The names of the badges.
     *
     * @return array
     */
    #[Computed]
    public function badgeNames(): array
    {
        return [
            'PREMIERE' => __('Premiere'),
            'NEW_SEASON' => __('New Season'),
            'SPECIAL_EVENT' => __('Special Event'),
            'MAJOR_UPDATE' => __('Major Update'),
            'LIVE_EVENT' => __('Live Event'),
            'CHALLENGE' => __('Challenge'),
            'COMPETITION' => __('Competition'),
        ];
    }

    /**
     * The names of the locales.
     *
     * @return array
     */
    #[Computed]
    public function localeNames(): array
    {
        return [
            'en-US' => __('English (U.S.)'),
            'ja' => __('Japanese'),
            'pt-BR' => __('Portuguese (Brazil)'),
            'es-MX' => __('Spanish (Mexico)'),
            'es-ES' => __('Spanish (Spain)'),
            'ar-SA' => __('Arabic (Saudi Arabia)'),
        ];
    }

    /**
     * Pick the anime and fill in its event copy and schedule.
     *
     * @param int $animeID
     *
     * @return void
     */
    public function pickAnime(int $animeID): void
    {
        $anime = Anime::withoutGlobalScopes()->find($animeID);

        if ($anime === null) {
            return;
        }

        $events = app(AppStoreAnimeEventService::class);
        $copy = $events->copies($anime, [AppStoreAnimeEventService::PRIMARY_LOCALE])[AppStoreAnimeEventService::PRIMARY_LOCALE];
        $startsAt = $anime->started_at?->copy()->startOfDay();

        $this->values = [
            ...$this->values,
            'anime_id' => (string) $anime->id,
            'name' => $copy['name'],
            'short_description' => $copy['short'],
            'long_description' => $copy['long'],
            'starts_at' => $startsAt?->format('Y-m-d\TH:i') ?? '',
            'ends_at' => $startsAt?->copy()->addDays(30)->format('Y-m-d\TH:i') ?? '',
            'publishes_at' => $startsAt?->copy()->subDays(CreateAppStoreAnimeEvent::MAX_PUBLISH_LEAD_DAYS)->format('Y-m-d\TH:i') ?? '',
            'deep_link' => $events->deepLink($anime),
        ];
        $this->animeSearch = '';
        unset($this->anime);
    }

    /**
     * Clear the anime picked.
     *
     * @return void
     */
    public function clearAnime(): void
    {
        $this->values['anime_id'] = '';
        unset($this->anime);
    }

    /**
     * Create the event in the background.
     *
     * @return void
     */
    public function create(): void
    {
        abort_unless(auth()->user()?->can('manage-store'), 403);

        $limits = AppStoreAnimeEventService::COPY_LIMITS;
        $this->resetErrorBag();
        $values = $this->validate([
            'values.anime_id' => ['required', 'integer', Rule::exists(Anime::class, 'id')],
            'values.badge' => ['required', Rule::in(CreateAppStoreAnimeEvent::BADGES)],
            'values.name' => ['required', 'string', 'max:' . $limits['name']],
            'values.short_description' => ['required', 'string', 'max:' . $limits['short']],
            'values.long_description' => ['required', 'string', 'max:' . $limits['long']],
            'values.starts_at' => ['required', 'date'],
            'values.ends_at' => ['required', 'date', 'after:values.starts_at'],
            'values.publishes_at' => ['required', 'date', 'before_or_equal:values.starts_at'],
            'values.deep_link' => ['nullable', 'string', 'max:255'],
            'values.is_purchase_required' => ['boolean'],
            'values.priority' => ['required', Rule::in(['NORMAL', 'HIGH'])],
            'values.locales' => ['required', 'array'],
            'values.locales.*' => [Rule::in(CreateAppStoreAnimeEvent::LOCALES)],
            'values.is_submitted' => ['boolean'],
        ], [], [
            'values.anime_id' => __('anime'),
            'values.short_description' => __('short description'),
            'values.long_description' => __('long description'),
            'values.starts_at' => __('start'),
            'values.ends_at' => __('end'),
            'values.publishes_at' => __('publish date'),
        ])['values'];

        $startsAt = Carbon::parse($values['starts_at']);

        if ($startsAt->diffInDays(Carbon::parse($values['ends_at'])) > CreateAppStoreAnimeEvent::MAX_EVENT_DAYS) {
            $this->addError('values.ends_at', __('Apple allows an event to run :x days at most.', ['x' => CreateAppStoreAnimeEvent::MAX_EVENT_DAYS]));
            return;
        }

        if (Carbon::parse($values['publishes_at'])->lessThan($startsAt->copy()->subDays(CreateAppStoreAnimeEvent::MAX_PUBLISH_LEAD_DAYS))) {
            $this->addError('values.publishes_at', __('Apple allows publishing :x days before the start at most.', ['x' => CreateAppStoreAnimeEvent::MAX_PUBLISH_LEAD_DAYS]));
            return;
        }

        $values['locales'] = array_values(array_unique([AppStoreAnimeEventService::PRIMARY_LOCALE, ...array_intersect(CreateAppStoreAnimeEvent::LOCALES, $values['locales'])]));
        $anime = $this->anime;

        CreateAppStoreAnimeEvent::dispatch($anime->id, $values, auth()->id());
        StaffAction::record(StaffActionKind::CreateAppStoreEvent, $anime, auth()->user(), ['badge' => $values['badge'], 'locales' => $values['locales'], 'is_submitted' => (bool) $values['is_submitted']]);

        session()->flash('success', __('The event is being created. It shows in the list once App Store Connect has it.'));
        $this->redirectRoute('staff.content.index', 'app-store-events', navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.content.app-store-event-form');
    }
}
