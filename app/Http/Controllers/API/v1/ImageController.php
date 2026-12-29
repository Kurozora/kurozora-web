<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\MediaType;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetImagesRequest;
use App\Http\Requests\GetRandomImageRequest;
use App\Http\Resources\ImageResource;
use App\Models\Media;
use App\Support\CatalogImages;
use Illuminate\Http\JsonResponse;

class ImageController extends Controller
{
    /**
     * Returns the images of the most popular or matching items of the given media type.
     *
     * @param GetImagesRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetImagesRequest $request): JsonResponse
    {
        $data = $request->validated();
        $items = CatalogImages::paginate(MediaType::fromValue($data['type']), $data['collection'], $data['query'] ?? '', $data['limit'] ?? 25)
            ->appends($request->safe()->except('cursor'));

        $nextPageURL = str_replace($request->root(), '', $items->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => ImageResource::collection(CatalogImages::imagesOf($items, $data['collection'])),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns random images from a collection of the given media type.
     *
     * @param GetRandomImageRequest $request
     *
     * @return JsonResponse
     */
    public function random(GetRandomImageRequest $request): JsonResponse
    {
        $data = $request->validated();
        $mediaType = MediaType::fromValue($data['type']);
        $modelType = $mediaType->toModel();

        // Get random images
        $images = Media::with('model')
            ->where([
                ['collection_name', '=', $data['collection']],
                ['model_type', '=', $modelType],
            ])
            ->whereMorphRelation('model', [$modelType], function ($query) use ($mediaType, $modelType) {
                CatalogImages::onlySafe($query, $mediaType);

                $query->whereRaw('`' . $modelType::TABLE_NAME . '`.`id` >= FLOOR(RAND() * (SELECT MAX(`' . $modelType::TABLE_NAME . '`.`id`) FROM `' . $modelType::TABLE_NAME . '`))');
            })
            ->limit($data['limit'] ?? 10)
            ->get();

        // Show images in response
        return JSONResult::success([
            'data' => ImageResource::collection($images)
        ]);
    }
}
