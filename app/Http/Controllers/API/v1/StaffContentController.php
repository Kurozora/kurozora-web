<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetStaffContentMatchesRequest;
use App\Http\Requests\GetStaffContentRequest;
use App\Http\Requests\MoveExploreCategoryRequest;
use App\Http\Requests\SaveStaffContentRequest;
use App\Http\Resources\StaffContentFormResource;
use App\Livewire\Staff\RecordForm;
use App\Services\StaffContentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StaffContentController extends Controller
{
    /**
     * Returns the app content of a kind matching the search.
     *
     * @param GetStaffContentRequest $request
     * @param string                 $kind
     * @param StaffContentService    $staffContentService
     *
     * @return JsonResponse
     */
    public function index(GetStaffContentRequest $request, string $kind, StaffContentService $staffContentService): JsonResponse
    {
        abort_unless(auth()->user()->can(StaffContentService::gateOf($kind)), 403);

        $records = $staffContentService->records($kind, (string) ($request->validated('search') ?? ''))
            ->withQueryString();
        $nextPageURL = str_replace($request->root(), '', $records->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => collect($staffContentService->rows($kind, collect($records->items())))->map(fn (array $row) => [
                'id' => (string) $row['key'],
                'type' => 'staff-content',
                'attributes' => [
                    'kind' => $kind,
                    'name' => $row['label'],
                    'detail' => $row['detail'] === '' ? null : $row['detail'],
                    'imageURL' => $staffContentService->realImageURL($row['image']),
                    'imageShape' => $row['imageShape'],
                    'isNSFW' => (bool) $row['isNSFW'],
                ],
            ])->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the form of a new piece of app content.
     *
     * @param string              $kind
     * @param StaffContentService $staffContentService
     *
     * @return JsonResponse
     */
    public function create(string $kind, StaffContentService $staffContentService): JsonResponse
    {
        return JSONResult::success([
            'data' => [StaffContentFormResource::make($staffContentService->form($kind), $kind)],
        ]);
    }

    /**
     * Adds a piece of app content.
     *
     * @param SaveStaffContentRequest $request
     * @param string                  $kind
     * @param StaffContentService     $staffContentService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function store(SaveStaffContentRequest $request, string $kind, StaffContentService $staffContentService): JsonResponse
    {
        return $this->saved($request, $kind, $staffContentService->form($kind), $staffContentService);
    }

    /**
     * Returns the form of a piece of app content.
     *
     * @param string              $kind
     * @param int                 $id
     * @param StaffContentService $staffContentService
     *
     * @return JsonResponse
     */
    public function show(string $kind, int $id, StaffContentService $staffContentService): JsonResponse
    {
        return JSONResult::success([
            'data' => [StaffContentFormResource::make($staffContentService->form($kind, $this->record($kind, $id)), $kind)],
        ]);
    }

    /**
     * Saves the changes to a piece of app content.
     *
     * @param SaveStaffContentRequest $request
     * @param string                  $kind
     * @param int                     $id
     * @param StaffContentService     $staffContentService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(SaveStaffContentRequest $request, string $kind, int $id, StaffContentService $staffContentService): JsonResponse
    {
        return $this->saved($request, $kind, $staffContentService->form($kind, $this->record($kind, $id)), $staffContentService);
    }

    /**
     * Deletes a piece of app content.
     *
     * @param string              $kind
     * @param int                 $id
     * @param StaffContentService $staffContentService
     *
     * @return JsonResponse
     */
    public function destroy(string $kind, int $id, StaffContentService $staffContentService): JsonResponse
    {
        $staffContentService->delete($staffContentService->form($kind, $this->record($kind, $id)), auth()->user());

        return JSONResult::success();
    }

    /**
     * Returns the subjects of a kind matching a search.
     *
     * @param GetStaffContentMatchesRequest $request
     * @param string                        $kind
     * @param StaffContentService           $staffContentService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function matches(GetStaffContentMatchesRequest $request, string $kind, StaffContentService $staffContentService): JsonResponse
    {
        $data = $request->validated();
        $rows = $staffContentService->subjectMatches($staffContentService->form($kind), $data['field'], $data['subjectKind'], (string) ($data['search'] ?? ''));

        return JSONResult::success([
            'data' => array_map(fn (array $row) => [
                'id' => (string) $row['id'],
                'type' => 'staff-subjects',
                'attributes' => $row,
            ], $rows),
        ]);
    }

    /**
     * Returns the word the daily puzzle schedule would pick next.
     *
     * @param StaffContentService $staffContentService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function scheduledWord(StaffContentService $staffContentService): JsonResponse
    {
        $row = $staffContentService->scheduledWord();

        return JSONResult::success([
            'data' => [[
                'id' => (string) $row['id'],
                'type' => 'staff-subjects',
                'attributes' => $row,
            ]],
        ]);
    }

    /**
     * Moves an explore category to a new position.
     *
     * @param MoveExploreCategoryRequest $request
     * @param int                        $id
     * @param StaffContentService        $staffContentService
     *
     * @return JsonResponse
     */
    public function move(MoveExploreCategoryRequest $request, int $id, StaffContentService $staffContentService): JsonResponse
    {
        $staffContentService->moveExploreCategory($this->record('explore-categories', $id)->getKey(), (int) $request->validated('position'), auth()->user());

        return JSONResult::success();
    }

    /**
     * The record of a kind.
     *
     * @param string $kind
     * @param int    $id
     *
     * @return Model
     */
    private function record(string $kind, int $id): Model
    {
        $modelClass = StaffContentService::KINDS[$kind];

        return $modelClass::withoutGlobalScopes()->findOrFail($id);
    }

    /**
     * Saves the request into the form and returns the record's form.
     *
     * @param SaveStaffContentRequest $request
     * @param string                  $kind
     * @param RecordForm              $form
     * @param StaffContentService     $staffContentService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    private function saved(SaveStaffContentRequest $request, string $kind, RecordForm $form, StaffContentService $staffContentService): JsonResponse
    {
        $data = $request->validated();
        $staffContentService->fill($form, (array) ($data['values'] ?? []), $request->file('images', []), (array) ($data['removedImages'] ?? []), (array) ($data['imageOrder'] ?? []), $request->items());
        $record = $staffContentService->save($form, auth()->user()) ?? $form->record();

        return JSONResult::success([
            'data' => [StaffContentFormResource::make($staffContentService->form($kind, $record->fresh()), $kind)],
        ]);
    }
}
