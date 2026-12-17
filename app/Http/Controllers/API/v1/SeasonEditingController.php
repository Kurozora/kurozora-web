<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Requests\CreateEntryRequest;
use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RenumberEpisodesRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Http\Requests\UseEpisodeToolRequest;
use App\Livewire\Season\EpisodeTools;
use App\Models\ContributionChange;
use App\Models\Episode;
use App\Models\FieldLock;
use App\Models\Season;
use App\Services\ContributionService;
use App\Services\EpisodeRenumberingService;
use App\Services\EpisodeToolsService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

class SeasonEditingController extends EntryEditingController
{
    /**
     * Returns the current value of every field of the season people can edit.
     *
     * @param Season $season
     *
     * @return JsonResponse
     */
    public function edit(Season $season): JsonResponse
    {
        return $this->editEntry($season);
    }

    /**
     * Returns the records a field of the season can pick from.
     *
     * @param Season $season
     *
     * @return JsonResponse
     */
    public function search(Season $season): JsonResponse
    {
        return $this->searchEntry($season);
    }

    /**
     * Returns how a drafted row of the season reads.
     *
     * @param Season $season
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(Season $season): JsonResponse
    {
        return $this->describeEntryRow($season);
    }

    /**
     * Stages an uploaded image so a change can add it to the season.
     *
     * @param StageTitleImageRequest $request
     * @param Season                 $season
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageImage(StageTitleImageRequest $request, Season $season): JsonResponse
    {
        return $this->stageEntryImage($request, $season);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param Season $season
     * @param string $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(Season $season, string $upload): JsonResponse
    {
        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Applies the signed-in user's changes to the season, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Season                   $season
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, Season $season, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $season, $contributionService);
    }

    /**
     * Adds an episode to the season, or keeps it for review as a suggestion.
     *
     * @param CreateEntryRequest  $request
     * @param Season              $season
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function createEpisode(CreateEntryRequest $request, Season $season, ContributionService $contributionService): JsonResponse
    {
        return $this->createEntry($request, new Episode(['season_id' => $season->id]), $contributionService);
    }

    /**
     * Returns the fields of a new episode of the season.
     *
     * @param Season $season
     *
     * @return JsonResponse
     */
    public function newEpisode(Season $season): JsonResponse
    {
        return $this->newChildEntry(new Episode, $season);
    }

    /**
     * Returns the episodes renumbering the season serially would change.
     *
     * @param RenumberEpisodesRequest   $request
     * @param Season                    $season
     * @param EpisodeRenumberingService $episodeRenumberingService
     *
     * @return JsonResponse
     */
    public function renumberPlan(RenumberEpisodesRequest $request, Season $season, EpisodeRenumberingService $episodeRenumberingService): JsonResponse
    {
        $data = $request->validated();

        return JSONResult::success([
            'data' => $episodeRenumberingService->plan($season, $data['order'], (bool) $data['number_overall'])
                ->map(fn (array $change) => [
                    'episodeID' => (string) $change['episode']->id,
                    'title' => $change['episode']->title,
                    'oldNumber' => $change['oldNumber'],
                    'newNumber' => $change['newNumber'],
                    'oldNumberTotal' => $change['oldNumberTotal'],
                    'newNumberTotal' => $change['newNumberTotal'],
                ])
                ->values(),
        ]);
    }

    /**
     * Renumbers the season's episodes serially.
     *
     * @param RenumberEpisodesRequest   $request
     * @param Season                    $season
     * @param EpisodeRenumberingService $episodeRenumberingService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function renumber(RenumberEpisodesRequest $request, Season $season, EpisodeRenumberingService $episodeRenumberingService): JsonResponse
    {
        $data = $request->validated();

        return JSONResult::success([
            'data' => [
                'renumberedCount' => $episodeRenumberingService->renumber($season, auth()->user(), $data['order'], (bool) $data['number_overall'], trim($data['note'])),
            ],
        ]);
    }

    /**
     * Returns the episode tools with the chosen tool's inputs and preview.
     *
     * @param UseEpisodeToolRequest $request
     * @param Season                $season
     *
     * @return JsonResponse
     */
    public function episodeTools(UseEpisodeToolRequest $request, Season $season): JsonResponse
    {
        $tool = (string) request()->query('tool', EpisodeToolsService::ADD);
        $episodeTools = Livewire::new(EpisodeTools::class);
        $episodeTools->season = $season;
        $episodeTools->tool = in_array($tool, EpisodeToolsService::TOOLS, true) ? $tool : EpisodeToolsService::ADD;
        $episodeTools->options = $request->validated()['options'] ?? [];
        $startingOptions = $episodeTools->startingOptions();

        return JSONResult::success([
            'data' => [
                'tools' => collect($episodeTools->toolNames())
                    ->map(fn (string $name, string $key) => ['key' => $key, 'name' => $name])
                    ->values(),
                'tool' => $episodeTools->tool,
                'description' => $episodeTools->description(),
                'fields' => collect($episodeTools->optionFields())
                    ->map(fn (array $field) => $field + ['value' => blank($startingOptions[$field['key']] ?? null) ? null : (string) $startingOptions[$field['key']]])
                    ->values(),
                'summary' => $episodeTools->summary(),
                'rows' => $episodeTools->previewRows()
                    ->map(fn (array $row) => ['title' => (string) $row['title'], 'detail' => $row['detail']])
                    ->values(),
                'blockers' => $episodeTools->plan()['blockers'],
                'canApply' => $episodeTools->canApply(),
                'takesNote' => $episodeTools->takesNote(),
            ],
        ]);
    }

    /**
     * Returns what an episode tool would do to the season.
     *
     * @param UseEpisodeToolRequest $request
     * @param Season                $season
     * @param string                $tool
     * @param EpisodeToolsService   $episodeToolsService
     *
     * @return JsonResponse
     */
    public function episodeToolPlan(UseEpisodeToolRequest $request, Season $season, string $tool, EpisodeToolsService $episodeToolsService): JsonResponse
    {
        $plan = $episodeToolsService->plan($season, $tool, $request->validated()['options'] ?? []);

        return JSONResult::success([
            'data' => [
                'blockers' => $plan['blockers'],
                'newSeason' => $plan['newSeason'],
                'seasonChanges' => collect($plan['seasonChanges'])
                    ->map(fn (array $seasonChange) => [
                        'seasonID' => (string) $seasonChange['season']->id,
                        'title' => $seasonChange['season']->title,
                        'values' => $this->toolValues($seasonChange['values']),
                    ])
                    ->values(),
                'changes' => collect($plan['changes'])
                    ->map(fn (array $change) => [
                        'episodeID' => (string) $change['episode']->id,
                        'title' => $change['episode']->title,
                        'values' => $this->toolValues($change['values']),
                    ])
                    ->values(),
                'creates' => $plan['creates'],
                'missing' => collect($plan['missing'])
                    ->map(fn (array $missing) => [
                        'episodeID' => (string) $missing['episode']->id,
                        'title' => $missing['episode']->title,
                        'fields' => $missing['fields'],
                    ])
                    ->values(),
                'linkChangeCount' => count($plan['linkChanges']),
            ],
        ]);
    }

    /**
     * Runs an episode tool on the season.
     *
     * @param UseEpisodeToolRequest $request
     * @param Season                $season
     * @param string                $tool
     * @param EpisodeToolsService   $episodeToolsService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function useEpisodeTool(UseEpisodeToolRequest $request, Season $season, string $tool, EpisodeToolsService $episodeToolsService): JsonResponse
    {
        $data = $request->validated();
        $note = isset($data['note']) ? trim($data['note']) : null;

        return JSONResult::success([
            'data' => [
                'changedCount' => $episodeToolsService->apply($season, $tool, $data['options'] ?? [], auth()->user(), $note),
            ],
        ]);
    }

    /**
     * The old and new value of each field an episode tool changes.
     *
     * @param array $values
     *
     * @return array
     */
    private function toolValues(array $values): array
    {
        return collect($values)
            ->map(fn (array $value) => ['old' => $value[0], 'new' => $value[1]])
            ->all();
    }

    /**
     * Sets a change's field on the season back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Season              $season
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, Season $season, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $season, $contributionChange, $contributionService);
    }

    /**
     * Returns the locks on the season.
     *
     * @param Season $season
     *
     * @return JsonResponse
     */
    public function locks(Season $season): JsonResponse
    {
        return $this->entryLocks($season);
    }

    /**
     * Returns the fields of the season a lock can cover.
     *
     * @param Season $season
     *
     * @return JsonResponse
     */
    public function lockableFields(Season $season): JsonResponse
    {
        return $this->entryLockableFields($season);
    }

    /**
     * Locks a field of the season, or the whole season.
     *
     * @param LockFieldRequest    $request
     * @param Season              $season
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, Season $season, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $season, $contributionService);
    }

    /**
     * Releases a lock on the season.
     *
     * @param Season              $season
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(Season $season, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($season, $fieldLock, $contributionService);
    }
}
