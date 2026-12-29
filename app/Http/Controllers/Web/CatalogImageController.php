<?php

namespace App\Http\Controllers\Web;

use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetImagesRequest;
use App\Models\Media;
use App\Support\CatalogImages;
use Illuminate\Http\JsonResponse;

class CatalogImageController extends Controller
{
    /**
     * Returns the catalog images a user can pick from.
     *
     * @param GetImagesRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetImagesRequest $request): JsonResponse
    {
        $data = $request->validated();
        $type = MediaType::fromValue($data['type']);
        $hasName = $type->in([MediaType::Characters, MediaType::Studios]);
        $items = CatalogImages::paginate($type, $data['collection'], $data['query'] ?? '', $data['limit'] ?? 24)
            ->withPath(route('search.images', absolute: false))
            ->appends($request->safe()->except('cursor'));

        return response()->json([
            'images' => CatalogImages::imagesOf($items, $data['collection'])
                ->map(fn (Media $image) => [
                    'url' => $image->getFullUrl(),
                    'thumbnail' => $image->smallestCopyUrl(),
                    'title' => $hasName ? $image->model->name : $image->model->title,
                ]),
            'next' => $items->nextPageUrl(),
        ]);
    }
}
