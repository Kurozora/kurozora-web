<?php

namespace App\Livewire\Staff\Content;

use App\Enums\MediaCollection;
use App\Livewire\Staff\RecordForm;
use App\Models\Achievement;
use App\Models\AchievementTrackable;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class AchievementForm extends RecordForm
{
    /**
     * The rule a color value follows.
     *
     * @var string
     */
    const string COLOR_RULE = 'regex:/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/';

    /**
     * The kinds of titles an achievement can track.
     *
     * @var string[]
     */
    const array ITEM_KINDS = [Anime::class, Manga::class, Game::class];

    /**
     * The one-off life events an achievement can unlock on, and their names.
     *
     * @return array
     */
    public static function codeNames(): array
    {
        return [
            'newcomer' => __('Newcomer · signed up'),
            'marathoner' => __('Marathoner · binged a season in one sitting'),
            'night_owl' => __('Night Owl · watched late into the night'),
            'vip' => __('VIP · Pro or Kurozora+'),
            'customizer' => __('Customizer · built a personal app theme'),
            'cinephile' => __('Cinephile · completed every anime movie'),
            'loyalist' => __('Loyalist · completed a long-running anime'),
            'gearhead' => __('Gearhead · completed a mecha anime'),
            'simulcaster' => __('Simulcaster · finished an episode soon after it aired'),
            'speedrunner' => __('Speedrunner · finished a long anime in a short span'),
            'otaku_master' => __('Otaku Master · reached the Contributor tier'),
            'completionist_extraordinaire' => __('Completionist Extraordinaire · completed a title and all its related entries'),
            'rockstar' => __('Rockstar · bought a Tip Jar product'),
            'critic' => __('Critic · 100 reviews, 3 of which led a reactor to the title'),
            'explorer' => __('Explorer · added a title from a seasonal archive page'),
            'patron' => __('Patron · an active patron of the Kurozora Patreon campaign'),
            'trendsetter' => __('Trendsetter · tracked a title at least 30 days before it caught on'),
        ];
    }

    /**
     * The counts an achievement can track, and their names.
     *
     * @return array
     */
    public static function metricNames(): array
    {
        return [
            'library_completed_count' => __('Anime completed'),
            'library_count' => __('Library entries'),
            'active_days_count' => __('Days active'),
            'interaction_count' => __('Comments and reactions'),
            'reputation_count' => __('Reputation'),
            'feed_hearts_received' => __('Hearts received on feed posts'),
        ];
    }

    /**
     * Prepare the component.
     *
     * @param Achievement|null $achievement
     *
     * @return void
     */
    public function mount(?Achievement $achievement = null): void
    {
        $achievement = $achievement?->exists ? $achievement : null;
        $this->mountRecord($achievement);
        $this->itemKind = Anime::class;
        $this->items = $achievement === null ? [] : $achievement->trackables()
            ->get(['id', 'trackable_type', 'trackable_id'])
            ->map(fn (AchievementTrackable $trackable) => ['key' => (string) $trackable->id, 'id' => $trackable->id, 'type' => $trackable->trackable_type, 'modelID' => (int) $trackable->trackable_id])
            ->all();
        $this->startingItems = $this->items;
    }

    /**
     * The kinds of entries the item list can hold.
     *
     * @return string[]
     */
    public function itemKinds(): array
    {
        return self::ITEM_KINDS;
    }

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    public function sections(): array
    {
        return [
            'general' => [
                'name' => __('General'),
                'fields' => [
                    'name' => ['name' => __('Name'), 'type' => 'text', 'placeholder' => __('Name the achievement')],
                    'description' => ['name' => __('Description'), 'type' => 'textarea', 'placeholder' => __('What someone did to earn it')],
                    'is_unlockable' => ['name' => __('Unlockable'), 'type' => 'toggle', 'help' => __('Whether everyone sees it as one to earn. When off, only the people who have it see it.')],
                    'metric' => ['name' => __('Metric'), 'type' => 'select', 'options' => self::metricNames(), 'help' => __('The count this achievement tracks toward its threshold. Leave as None for achievements unlocked through a trackable, a code, or granted by hand.')],
                    'threshold' => ['name' => __('Threshold'), 'type' => 'number', 'placeholder' => __('Value the metric must reach')],
                    'code' => ['name' => __('Code'), 'type' => 'select', 'options' => self::codeNames(), 'help' => __('A one-off life event this achievement unlocks on, such as signing up. Leave as None for achievements with a metric, a trackable, or granted by hand.')],
                ],
            ],
            'colors' => [
                'name' => __('Colors'),
                'fields' => [
                    'background_color' => ['name' => __('Background Color'), 'type' => 'color', 'default' => '#000000'],
                    'text_color' => ['name' => __('Text Color'), 'type' => 'color', 'default' => '#FFFFFF'],
                ],
            ],
        ];
    }

    /**
     * The validation rules of the values.
     *
     * @return array
     */
    public function valueRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_unlockable' => ['boolean'],
            'metric' => ['nullable', Rule::in(array_keys(self::metricNames()))],
            'threshold' => ['nullable', 'integer', 'min:1'],
            'code' => ['nullable', Rule::in(array_keys(self::codeNames())), Rule::unique(Achievement::class, 'code')->ignore($this->recordID)],
            'background_color' => ['required', 'string', self::COLOR_RULE],
            'text_color' => ['required', 'string', self::COLOR_RULE],
        ];
    }

    /**
     * The number of changes to the trackables.
     *
     * @return int
     */
    protected function extraChangeCount(): int
    {
        $startingIDs = array_column($this->startingItems, 'id');
        $keptIDs = array_values(array_filter(array_column($this->items, 'id')));
        $added = count(array_filter($this->items, fn (array $item) => $item['id'] === null));
        $removed = count(array_diff($startingIDs, $keptIDs));

        return $added + $removed;
    }

    /**
     * Save the trackables linked to the achievement.
     *
     * @param Model $record
     *
     * @return array The changes to record.
     */
    public function saveExtras(Model $record): array
    {
        if ($this->extraChangeCount() === 0) {
            return [];
        }

        $keptIDs = array_values(array_filter(array_column($this->items, 'id')));
        $removedIDs = array_values(array_diff(array_column($this->startingItems, 'id'), $keptIDs));

        if (!empty($removedIDs)) {
            AchievementTrackable::whereKey($removedIDs)->delete();
        }

        foreach ($this->items as $item) {
            if ($item['id'] === null) {
                $record->trackables()->create(['trackable_type' => $item['type'], 'trackable_id' => $item['modelID']]);
            }
        }

        $describe = fn (array $item) => $item['type'] . ':' . $item['modelID'];

        return [
            'trackables' => [
                'old' => array_map($describe, $this->startingItems),
                'new' => array_map($describe, $this->items),
            ],
        ];
    }

    /**
     * The view of the parts of the form beyond its fields.
     *
     * @return string|null
     */
    protected function extrasView(): ?string
    {
        return 'livewire.staff.content.achievement-trackables';
    }

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    public function modelClass(): string
    {
        return Achievement::class;
    }

    /**
     * The gate someone needs to use the form.
     *
     * @return string
     */
    public function gate(): string
    {
        return 'administer';
    }

    /**
     * The address of the page listing the records.
     *
     * @return string
     */
    public function indexURL(): string
    {
        return route('staff.content.index', 'achievements');
    }

    /**
     * The address of a record's edit page.
     *
     * @param Model $record
     *
     * @return string
     */
    protected function editURL(Model $record): string
    {
        return route('staff.content.edit', ['achievements', $record->getKey()]);
    }

    /**
     * The media collection of the record's images.
     *
     * @return string|null
     */
    public function imageCollection(): ?string
    {
        return MediaCollection::Symbol;
    }

    /**
     * Whether the record has one image at most.
     *
     * @return bool
     */
    public function isSingleImage(): bool
    {
        return true;
    }

    /**
     * The name of the record's images.
     *
     * @return string
     */
    public function imagesName(): string
    {
        return __('Symbol');
    }
}
