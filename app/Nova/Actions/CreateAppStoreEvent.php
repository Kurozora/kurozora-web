<?php

namespace App\Nova\Actions;

use App\Exceptions\AppStoreConnectException;
use App\Models\Anime;
use App\Models\AppStoreEvent;
use App\Services\AppStoreConnectService;
use App\Services\AppStoreEventArtService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Actions\ActionResponse;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\Hidden;
use Laravel\Nova\Fields\MultiSelect;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use RuntimeException;
use Throwable;

class CreateAppStoreEvent extends Action implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    /**
     * The displayable name of the action.
     *
     * @var string
     */
    public $name = 'Create App Store event';

    /**
     * Confirmation message shown before execution.
     *
     * @var string
     */
    public $confirmText = 'Creates a draft in-app event in App Store Connect, renders the event card and details page from this anime’s key art, and uploads both for every selected locale. Nothing reaches App Review unless "Submit for review" is on.';

    /**
     * Button labels.
     *
     * @var string
     */
    public $confirmButtonText = 'Create event';

    /**
     * @var string
     */
    public $cancelButtonText = 'Cancel';

    /**
     * The locale every unlocalized storefront falls back to.
     */
    private const string PRIMARY_LOCALE = 'en-US';

    /**
     * Apple's character limit for an event name.
     */
    private const int NAME_LIMIT = 30;

    /**
     * Apple's character limit for a short description.
     */
    private const int SHORT_LIMIT = 50;

    /**
     * Apple's character limit for a long description.
     */
    private const int LONG_LIMIT = 120;

    /**
     * Apple's character limit for a reference name.
     */
    private const int REFERENCE_NAME_LIMIT = 64;

    /**
     * Apple's maximum event duration in days.
     */
    private const int MAX_EVENT_DAYS = 31;

    /**
     * Apple's maximum publish lead in days.
     */
    private const int MAX_PUBLISH_LEAD_DAYS = 14;

    /**
     * The event types App Store Connect accepts.
     */
    private const array BADGES = [
        'PREMIERE' => 'Premiere',
        'NEW_SEASON' => 'New season',
        'SPECIAL_EVENT' => 'Special event',
        'MAJOR_UPDATE' => 'Major update',
        'LIVE_EVENT' => 'Live event',
        'CHALLENGE' => 'Challenge',
        'COMPETITION' => 'Competition',
    ];

    /**
     * The 18 live App Store locales.
     */
    private const array LOCALES = [
        'ar-SA' => 'Arabic (Saudi Arabia)',
        'de-DE' => 'German (Germany)',
        'en-US' => 'English (U.S.)',
        'es-ES' => 'Spanish (Spain)',
        'es-MX' => 'Spanish (Mexico)',
        'fr-FR' => 'French (France)',
        'id' => 'Indonesian',
        'it' => 'Italian',
        'ja' => 'Japanese',
        'ko' => 'Korean',
        'nl-NL' => 'Dutch (Netherlands)',
        'pt-BR' => 'Portuguese (Brazil)',
        'pt-PT' => 'Portuguese (Portugal)',
        'ru' => 'Russian',
        'th' => 'Thai',
        'tr' => 'Turkish',
        'vi' => 'Vietnamese',
        'zh-Hans' => 'Chinese (Simplified)',
    ];

    /**
     * The catalog translation locale behind each App Store locale.
     */
    private const array CATALOG_LOCALES = [
        'ar-SA' => 'ar',
        'de-DE' => 'de',
        'en-US' => 'en',
        'es-ES' => 'es',
        'es-MX' => 'es',
        'fr-FR' => 'fr',
        'id' => 'id',
        'it' => 'it',
        'ja' => 'ja',
        'ko' => 'ko',
        'nl-NL' => 'nl',
        'pt-BR' => 'pt',
        'pt-PT' => 'pt',
        'ru' => 'ru',
        'th' => 'th',
        'tr' => 'tr',
        'vi' => 'vi',
        'zh-Hans' => 'zh',
    ];

    /**
     * The locales a run covers by default.
     */
    private const array DEFAULT_LOCALES = ['en-US', 'pt-BR', 'es-MX', 'es-ES', 'ar-SA', 'ja'];

    /**
     * The title-driven copy templates from the event plan.
     */
    private const array COPY_TEMPLATES = [
        'PREMIERE' => [
            'short' => 'New episodes, tracked from episode one.',
            'long' => 'Add {Title} to your library before it starts and get a reminder when each episode airs.',
        ],
        'NEW_SEASON' => [
            'short' => 'New episodes, tracked every week.',
            'long' => 'Follow {Title} in your library and get a reminder when each new episode airs.',
        ],
    ];

    /**
     * Create one in-app event per selected anime.
     *
     * @param ActionFields $fields
     * @param Collection $models
     *
     * @return ActionResponse
     */
    public function handle(ActionFields $fields, Collection $models): ActionResponse
    {
        $schedule = $this->schedule($fields);
        $violations = $this->violations($fields, $schedule);

        if ($violations !== []) {
            return Action::danger(implode(' ', $violations));
        }

        $created = 0;
        $failed = 0;
        $firstError = null;

        foreach ($models as $anime) {
            /** @var Anime $anime */
            try {
                $this->createFor($anime, $fields, $schedule);
                $this->markAsFinished($anime);
                $created++;
            } catch (Throwable $e) {
                $failed++;
                $firstError ??= sprintf('%s: %s', $anime->original_title, $this->reason($e));

                Log::error('CreateAppStoreEvent failed.', [
                    'anime_id' => $anime->id,
                    'error' => $e->getMessage(),
                ]);

                $this->markAsFailed($anime, $this->reason($e));
            }
        }

        if ($failed > 0) {
            return Action::danger(sprintf('Created %d, failed %d. First error: %s', $created, $failed, $firstError));
        }

        return Action::message(sprintf('Created %d in-app event(s).', $created));
    }

    /**
     * Get the fields available on the action.
     *
     * @param NovaRequest $request
     *
     * @return array
     */
    public function fields(NovaRequest $request): array
    {
        $anime = empty($request->resourceId) ? null : $request->findModel();
        $startsAt = $anime?->started_at?->copy()->startOfDay();

        return [
            Select::make('Badge', 'badge')
                ->options(self::BADGES)
                ->displayUsingLabels()
                ->default('PREMIERE')
                ->rules('required')
                ->help('The event type Apple draws on the card.'),

            Text::make('Name', 'name')
                ->default($anime === null ? null : $this->truncateAtWord($this->localizedTitle($anime, self::PRIMARY_LOCALE), self::NAME_LIMIT))
                ->rules('required', 'max:' . self::NAME_LIMIT)
                ->help('Title case. ' . self::NAME_LIMIT . ' characters at most, and never a call to action.'),

            Text::make('Short description', 'short_description')
                ->default(self::COPY_TEMPLATES['PREMIERE']['short'])
                ->rules('required', 'max:' . self::SHORT_LIMIT)
                ->help('Sentence case. ' . self::SHORT_LIMIT . ' characters at most. Shown on the event card.'),

            Textarea::make('Long description', 'long_description')
                ->default($anime === null ? null : $this->fillTemplate(self::COPY_TEMPLATES['PREMIERE']['long'], $this->localizedTitle($anime, self::PRIMARY_LOCALE)))
                ->rules('required', 'max:' . self::LONG_LIMIT)
                ->help('Sentence case. ' . self::LONG_LIMIT . ' characters at most. Shown on the event details page.'),

            DateTime::make('Starts at', 'starts_at')
                ->default($startsAt)
                ->rules('required')
                ->help('The moment the event goes live. Apple caps the run at ' . self::MAX_EVENT_DAYS . ' days.'),

            DateTime::make('Ends at', 'ends_at')
                ->default($startsAt?->copy()->addDays(30))
                ->rules('required'),

            DateTime::make('Publishes at', 'publishes_at')
                ->default($startsAt?->copy()->subDays(7))
                ->rules('required')
                ->help('Apple allows publishing up to ' . self::MAX_PUBLISH_LEAD_DAYS . ' days before the start.'),

            Text::make('Deep link', 'deep_link')
                ->default($anime === null ? null : 'kurozora://anime/' . $anime->id)
                ->nullable()
                ->help('Leave empty to derive kurozora://anime/{id} for every selected anime.'),

            Boolean::make('Purchase required', 'purchase_required')
                ->default(false),

            Select::make('Priority', 'priority')
                ->options([
                    'NORMAL' => 'Normal',
                    'HIGH' => 'High',
                ])
                ->displayUsingLabels()
                ->default('NORMAL')
                ->rules('required'),

            MultiSelect::make('Locales', 'locales')
                ->options(self::LOCALES)
                ->default(self::DEFAULT_LOCALES)
                ->rules('required')
                ->help('Every locale gets its own copy, event card, and details page.'),

            Boolean::make('Submit for review', 'submit_for_review')
                ->default(false)
                ->help('Leave off to keep the event a draft in App Store Connect.'),

            Hidden::make('Created by', 'created_by')
                ->default(fn (): ?int => $request->user()?->id),
        ];
    }

    /**
     * Create and persist one anime's event.
     *
     * @param Anime $anime
     * @param ActionFields $fields
     * @param array $schedule
     *
     * @return void
     *
     * @throws AppStoreConnectException
     */
    protected function createFor(Anime $anime, ActionFields $fields, array $schedule): void
    {
        $connect = app(AppStoreConnectService::class);
        $art = app(AppStoreEventArtService::class);

        $badge = $fields->get('badge');
        $locales = $this->locales($fields);
        $deepLink = $fields->get('deep_link') ?: 'kurozora://anime/' . $anime->id;
        $referenceName = Str::limit(sprintf('anime-%d-%s-%s', $anime->id, strtolower($badge), now()->format('Y-m-d')), self::REFERENCE_NAME_LIMIT, '');

        $event = $connect->createAppEvent([
            'referenceName' => $referenceName,
            'badge' => $badge,
            'deepLink' => $deepLink,
            'purchaseRequirement' => $fields->get('purchase_required') ? 'IN_APP_PURCHASE' : 'NO_COST_ASSOCIATED',
            'primaryLocale' => self::PRIMARY_LOCALE,
            'priority' => $fields->get('priority'),
            'purpose' => 'APPROPRIATE_FOR_ALL_USERS',
            'territorySchedules' => [
                [
                    'publishStart' => $schedule['publishes_at']->toIso8601ZuluString(),
                    'eventStart' => $schedule['starts_at']->toIso8601ZuluString(),
                    'eventEnd' => $schedule['ends_at']->toIso8601ZuluString(),
                ],
            ],
        ]);

        $eventId = $event['id'] ?? null;

        if (empty($eventId)) {
            throw new RuntimeException('App Store Connect returned no event id.');
        }

        foreach ($locales as $locale) {
            $this->localize($connect, $art, $anime, $eventId, $locale, $badge, $fields);
        }

        $submitted = (bool) $fields->get('submit_for_review');

        if ($submitted) {
            $connect->submitAppEvent($eventId);
        }

        AppStoreEvent::create([
            'asc_event_id' => $eventId,
            'reference_name' => $referenceName,
            'badge' => $badge,
            'model_type' => $anime->getMorphClass(),
            'model_id' => $anime->id,
            'deep_link' => $deepLink,
            'starts_at' => $schedule['starts_at'],
            'ends_at' => $schedule['ends_at'],
            'publishes_at' => $schedule['publishes_at'],
            'locales' => $locales,
            'state' => $submitted ? 'READY_FOR_REVIEW' : 'DRAFT',
            'submitted_at' => $submitted ? now() : null,
            'created_by' => $fields->get('created_by'),
        ]);
    }

    /**
     * Create one locale's copy and upload both of its assets.
     *
     * @param AppStoreConnectService $connect
     * @param AppStoreEventArtService $art
     * @param Anime $anime
     * @param string $eventId
     * @param string $locale
     * @param string $badge
     * @param ActionFields $fields
     *
     * @return void
     *
     * @throws AppStoreConnectException
     */
    protected function localize(AppStoreConnectService $connect, AppStoreEventArtService $art, Anime $anime, string $eventId, string $locale, string $badge, ActionFields $fields): void
    {
        $title = $this->localizedTitle($anime, $locale);
        $copy = $this->copyFor($locale, $badge, $title, $fields);

        $localization = $connect->createAppEventLocalization($eventId, $locale, $copy['name'], $copy['short'], $copy['long']);
        $localizationId = $localization['id'] ?? null;

        if (empty($localizationId)) {
            throw new RuntimeException(sprintf('App Store Connect returned no localization id for %s.', $locale));
        }

        $connect->uploadAppEventScreenshot($localizationId, 'EVENT_CARD', $art->renderCard($anime, $locale, $title, $badge));
        $connect->uploadAppEventScreenshot($localizationId, 'EVENT_DETAILS_PAGE', $art->renderDetails($anime, $locale, $title, $badge));
    }

    /**
     * Build one locale's name and descriptions.
     *
     * @param string $locale
     * @param string $badge
     * @param string $title
     * @param ActionFields $fields
     *
     * @return array
     */
    protected function copyFor(string $locale, string $badge, string $title, ActionFields $fields): array
    {
        $template = self::COPY_TEMPLATES[$badge] ?? null;

        if ($locale === self::PRIMARY_LOCALE || $template === null) {
            return [
                'name' => $this->truncateAtWord($fields->get('name'), self::NAME_LIMIT),
                'short' => $this->truncateAtWord($fields->get('short_description'), self::SHORT_LIMIT),
                'long' => $this->truncateAtWord($fields->get('long_description'), self::LONG_LIMIT),
            ];
        }

        return [
            'name' => $this->truncateAtWord($title, self::NAME_LIMIT),
            'short' => $this->truncateAtWord($template['short'], self::SHORT_LIMIT),
            'long' => $this->truncateAtWord($this->fillTemplate($template['long'], $title), self::LONG_LIMIT),
        ];
    }

    /**
     * Resolve an anime's title in the catalog locale behind an App Store locale.
     *
     * @param Anime $anime
     * @param string $locale
     *
     * @return string
     */
    protected function localizedTitle(Anime $anime, string $locale): string
    {
        $catalogLocale = self::CATALOG_LOCALES[$locale] ?? 'en';

        $title = $anime->translate($catalogLocale)?->title
            ?: $anime->translate('en')?->title;

        return $title ?: (string) $anime->original_title;
    }

    /**
     * Substitute a title into a copy template.
     *
     * @param string $template
     * @param string $title
     *
     * @return string
     */
    protected function fillTemplate(string $template, string $title): string
    {
        return str_replace('{Title}', $title, $template);
    }

    /**
     * Read the run's schedule off the submitted fields.
     *
     * @param ActionFields $fields
     *
     * @return array
     */
    protected function schedule(ActionFields $fields): array
    {
        return [
            'starts_at' => Carbon::parse($fields->get('starts_at')),
            'ends_at' => Carbon::parse($fields->get('ends_at')),
            'publishes_at' => Carbon::parse($fields->get('publishes_at')),
        ];
    }

    /**
     * Read the run's locales off the submitted fields.
     *
     * @param ActionFields $fields
     *
     * @return array
     */
    protected function locales(ActionFields $fields): array
    {
        $locales = (array) $fields->get('locales');
        $locales = array_values(array_intersect(array_keys(self::LOCALES), $locales));

        if (!in_array(self::PRIMARY_LOCALE, $locales, true)) {
            array_unshift($locales, self::PRIMARY_LOCALE);
        }

        return $locales;
    }

    /**
     * Collect every rule the submitted fields break.
     *
     * @param ActionFields $fields
     * @param array $schedule
     *
     * @return array
     */
    protected function violations(ActionFields $fields, array $schedule): array
    {
        $violations = [];

        $limits = [
            'Name' => [$fields->get('name'), self::NAME_LIMIT],
            'Short description' => [$fields->get('short_description'), self::SHORT_LIMIT],
            'Long description' => [$fields->get('long_description'), self::LONG_LIMIT],
        ];

        foreach ($limits as $label => [$value, $limit]) {
            if (mb_strlen((string) $value) > $limit) {
                $violations[] = sprintf('%s is %d characters, Apple allows %d.', $label, mb_strlen((string) $value), $limit);
            }
        }

        if ($schedule['ends_at']->lessThanOrEqualTo($schedule['starts_at'])) {
            $violations[] = 'The event must end after it starts.';
        } else if ($schedule['starts_at']->diffInDays($schedule['ends_at']) > self::MAX_EVENT_DAYS) {
            $violations[] = sprintf('The event runs longer than Apple’s %d day limit.', self::MAX_EVENT_DAYS);
        }

        if ($schedule['publishes_at']->greaterThan($schedule['starts_at'])) {
            $violations[] = 'The event cannot publish after it starts.';
        } else if ($schedule['publishes_at']->lessThan($schedule['starts_at']->copy()->subDays(self::MAX_PUBLISH_LEAD_DAYS))) {
            $violations[] = sprintf('The event cannot publish more than %d days before it starts.', self::MAX_PUBLISH_LEAD_DAYS);
        }

        return $violations;
    }

    /**
     * Trim text to a limit without splitting a word.
     *
     * @param string|null $text
     * @param int $limit
     *
     * @return string
     */
    protected function truncateAtWord(?string $text, int $limit): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text));

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $boundary = mb_strrpos($cut, ' ');

        if ($boundary !== false && $boundary > 0) {
            $cut = mb_substr($cut, 0, $boundary);
        }

        return rtrim($cut, " ,.:;");
    }

    /**
     * Surface Apple's own wording when it is available.
     *
     * @param Throwable $exception
     *
     * @return string
     */
    protected function reason(Throwable $exception): string
    {
        if ($exception instanceof AppStoreConnectException) {
            return $exception->detail ?? $exception->getMessage();
        }

        return $exception->getMessage();
    }
}
