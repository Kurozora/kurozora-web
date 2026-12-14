<?php

namespace App\Nova\Actions;

use App\Exceptions\AppStoreConnectException;
use App\Models\Anime;
use App\Models\AppStoreEvent;
use App\Services\AppStoreAnimeEventService;
use App\Services\AppStoreConnectService;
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
    public $confirmText = 'Creates an in-app event in App Store Connect, renders the event card and details page from this anime’s key art, and uploads both for every selected locale. Nothing reaches App Review unless "Submit for review" is on.';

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
     * The App Store locales the event copy is written in.
     */
    private const array LOCALES = [
        'en-US' => 'English (U.S.)',
        'ja' => 'Japanese',
        'pt-BR' => 'Portuguese (Brazil)',
        'es-MX' => 'Spanish (Mexico)',
        'es-ES' => 'Spanish (Spain)',
        'ar-SA' => 'Arabic (Saudi Arabia)',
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
                $this->createFor($anime, $fields, $schedule, $models->count() === 1);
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
        $model = empty($request->resourceId) ? null : $request->findModel();
        $anime = $model instanceof Anime ? $model : null;
        $events = app(AppStoreAnimeEventService::class);
        $copy = $anime === null ? null : $events->copies($anime, [AppStoreAnimeEventService::PRIMARY_LOCALE])[AppStoreAnimeEventService::PRIMARY_LOCALE];
        $startsAt = $anime?->started_at?->copy()->startOfDay();
        $limits = AppStoreAnimeEventService::COPY_LIMITS;

        return [
            Select::make('Badge', 'badge')
                ->options(self::BADGES)
                ->displayUsingLabels()
                ->default('PREMIERE')
                ->rules('required')
                ->help('The event type Apple draws on the card.'),

            Text::make('Name', 'name')
                ->default($copy['name'] ?? null)
                ->rules('required', 'max:' . $limits['name'])
                ->help('The English name. Title case, ' . $limits['name'] . ' characters at most, and never a call to action. With several anime selected, each uses its own name.'),

            Text::make('Short description', 'short_description')
                ->default($copy['short'] ?? AppStoreAnimeEventService::COPY[AppStoreAnimeEventService::PRIMARY_LOCALE]['short'])
                ->rules('required', 'max:' . $limits['short'])
                ->help('The English card text. Sentence case, ' . $limits['short'] . ' characters at most.'),

            Textarea::make('Long description', 'long_description')
                ->default($copy['long'] ?? null)
                ->rules('required', 'max:' . $limits['long'])
                ->help('The English details page text. Sentence case, ' . $limits['long'] . ' characters at most.'),

            DateTime::make('Starts at', 'starts_at')
                ->default($startsAt)
                ->rules('required')
                ->help('The moment the event goes live. Apple caps the run at ' . self::MAX_EVENT_DAYS . ' days.'),

            DateTime::make('Ends at', 'ends_at')
                ->default($startsAt?->copy()->addDays(30))
                ->rules('required'),

            DateTime::make('Publishes at', 'publishes_at')
                ->default($startsAt?->copy()->subDays(self::MAX_PUBLISH_LEAD_DAYS))
                ->rules('required')
                ->help('Apple allows publishing up to ' . self::MAX_PUBLISH_LEAD_DAYS . ' days before the start.'),

            Text::make('Deep link', 'deep_link')
                ->default($anime === null ? null : $events->deepLink($anime))
                ->nullable()
                ->help('Leave empty to open each selected anime in the app.'),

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
                ->default(array_keys(self::LOCALES))
                ->rules('required')
                ->help('Every locale gets its own copy. The artwork has no text, so every locale shares it.'),

            Boolean::make('Submit for review', 'submit_for_review')
                ->default(false)
                ->help('Leave off to keep the event a draft in App Store Connect. While App Review holds its limit of submissions, the event waits and the daily premiere run submits it.'),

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
     * @param bool $usesEnteredCopy
     *
     * @return void
     *
     * @throws AppStoreConnectException
     */
    protected function createFor(Anime $anime, ActionFields $fields, array $schedule, bool $usesEnteredCopy): void
    {
        $connect = app(AppStoreConnectService::class);
        $events = app(AppStoreAnimeEventService::class);

        $badge = $fields->get('badge');
        $locales = $this->locales($fields);
        $deepLink = $fields->get('deep_link') ?: $events->deepLink($anime);
        $referenceName = Str::limit(sprintf('anime-%d-%s-%s', $anime->id, strtolower($badge), now()->format('Y-m-d')), self::REFERENCE_NAME_LIMIT, '');
        $copies = $events->copies($anime, $locales);

        if ($usesEnteredCopy) {
            $copies[AppStoreAnimeEventService::PRIMARY_LOCALE] = [
                'name' => $events->fit((string) $fields->get('name'), AppStoreAnimeEventService::COPY_LIMITS['name']),
                'short' => $events->fit((string) $fields->get('short_description'), AppStoreAnimeEventService::COPY_LIMITS['short']),
                'long' => $events->fit((string) $fields->get('long_description'), AppStoreAnimeEventService::COPY_LIMITS['long']),
            ];
        }

        [$cardPath, $detailsPath] = $events->renderArt($anime);

        $event = $connect->createAppEvent([
            'referenceName' => $referenceName,
            'badge' => $badge,
            'deepLink' => $deepLink,
            'purchaseRequirement' => $fields->get('purchase_required') ? 'IN_APP_PURCHASE' : 'NO_COST_ASSOCIATED',
            'primaryLocale' => AppStoreAnimeEventService::PRIMARY_LOCALE,
            'priority' => $fields->get('priority'),
            'purpose' => 'APPROPRIATE_FOR_ALL_USERS',
            'territorySchedules' => [
                [
                    'territories' => $connect->listTerritoryIds(),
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

        foreach ($copies as $locale => $copy) {
            $localization = $connect->createAppEventLocalization($eventId, $locale, $copy['name'], $copy['short'], $copy['long']);
            $localizationId = $localization['id'] ?? null;

            if (empty($localizationId)) {
                throw new RuntimeException(sprintf('App Store Connect returned no localization id for %s.', $locale));
            }

            $connect->uploadAppEventScreenshot($localizationId, 'EVENT_CARD', $cardPath);
            $connect->uploadAppEventScreenshot($localizationId, 'EVENT_DETAILS_PAGE', $detailsPath);
        }

        $submitted = (bool) $fields->get('submit_for_review');
        $queued = $submitted && !$connect->submitAppEvent($eventId);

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
            'locales' => array_keys($copies),
            'state' => match (true) {
                $queued => 'QUEUED',
                $submitted => 'WAITING_FOR_REVIEW',
                default => 'DRAFT',
            },
            'submitted_at' => $submitted && !$queued ? now() : null,
            'created_by' => $fields->get('created_by'),
        ]);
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
        $locales = array_values(array_intersect(array_keys(self::LOCALES), (array) $fields->get('locales')));

        if (!in_array(AppStoreAnimeEventService::PRIMARY_LOCALE, $locales, true)) {
            array_unshift($locales, AppStoreAnimeEventService::PRIMARY_LOCALE);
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
        $limits = AppStoreAnimeEventService::COPY_LIMITS;

        $values = [
            'Name' => [$fields->get('name'), $limits['name']],
            'Short description' => [$fields->get('short_description'), $limits['short']],
            'Long description' => [$fields->get('long_description'), $limits['long']],
        ];

        foreach ($values as $label => [$value, $limit]) {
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
