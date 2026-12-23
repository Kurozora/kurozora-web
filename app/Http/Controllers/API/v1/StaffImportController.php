<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\StartCatalogImportRequest;
use App\Http\Resources\CatalogImportResource;
use App\Http\Resources\ImportRunResource;
use App\Models\ImportRun;
use App\Services\CatalogImportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StaffImportController extends Controller
{
    /**
     * Returns the imports the staff member can start.
     *
     * @param CatalogImportService $catalogImportService
     *
     * @return JsonResponse
     */
    public function index(CatalogImportService $catalogImportService): JsonResponse
    {
        $startingValues = $catalogImportService->startingValues();

        return JSONResult::success([
            'data' => collect($catalogImportService->importsFor(auth()->user()))
                ->map(fn (array $import, string $key) => new CatalogImportResource($key, $import, $startingValues))
                ->values(),
        ]);
    }

    /**
     * Returns the import runs, newest first.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function runs(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $runs = ImportRun::with(['startedBy' => fn ($query) => $query->withProfileEagerLoad(auth()->user())])
            ->orderByDesc('id')
            ->cursorPaginate($data['limit'] ?? 25)
            ->withQueryString();
        $nextPageURL = str_replace($request->root(), '', $runs->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => ImportRunResource::collection($runs->items()),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Starts an import.
     *
     * @param StartCatalogImportRequest $request
     * @param string                    $import
     * @param CatalogImportService      $catalogImportService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function start(StartCatalogImportRequest $request, string $import, CatalogImportService $catalogImportService): JsonResponse
    {
        $values = [...$catalogImportService->startingValues(), ...($request->validated('values') ?? [])];
        $values['force'] = filter_var($values['force'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $catalogImportService->start($import, $values, auth()->user());

        return JSONResult::success();
    }
}
