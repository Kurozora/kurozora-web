<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLibraryEmbedRequest;
use App\Http\Resources\LibraryEmbedResource;
use App\Models\LibraryEmbed;
use App\Support\ClientKinds;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class LibraryEmbedController extends Controller
{
    /**
     * Returns the authenticated user's library embeds.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $user = auth()->user();
        $libraryEmbeds = $user->libraryEmbeds()
            ->whereIn('kind', ClientKinds::of())
            ->orderBy('id')
            ->get()
            ->each
            ->setRelation('user', $user);

        return JSONResult::success([
            'data' => LibraryEmbedResource::collection($libraryEmbeds),
        ]);
    }

    /**
     * Adds an embed of the anime the authenticated user is watching.
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function create(): JsonResponse
    {
        $user = auth()->user();

        if ($user->libraryEmbeds()->count() >= LibraryEmbed::MAXIMUM_EMBEDS) {
            throw ValidationException::withMessages([
                'embeds' => __('You can add up to :x embeds.', ['x' => LibraryEmbed::MAXIMUM_EMBEDS]),
            ]);
        }

        $libraryEmbed = $user->libraryEmbeds()
            ->create()
            ->refresh()
            ->setRelation('user', $user);

        return JSONResult::success([
            'data' => LibraryEmbedResource::collection([$libraryEmbed]),
        ]);
    }

    /**
     * Returns the details of the given library embed.
     *
     * @param LibraryEmbed $libraryEmbed
     *
     * @return JsonResponse
     */
    public function details(LibraryEmbed $libraryEmbed): JsonResponse
    {
        $libraryEmbed->setRelation('user', auth()->user());

        return JSONResult::success([
            'data' => LibraryEmbedResource::collection([$libraryEmbed]),
        ]);
    }

    /**
     * Saves the given options of the library embed.
     *
     * @param UpdateLibraryEmbedRequest $request
     * @param LibraryEmbed              $libraryEmbed
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function update(UpdateLibraryEmbedRequest $request, LibraryEmbed $libraryEmbed): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        foreach (['light_theme', 'dark_theme'] as $themeKey) {
            if (!isset($data[$themeKey])) {
                continue;
            }

            if (LibraryEmbed::isPremiumTheme($data[$themeKey]) && !($user->is_subscribed || $user->is_pro)) {
                throw new AuthorizationException(__('Premium platform themes are only available to pro and subscribed users.'));
            }

            $data[$themeKey] = LibraryEmbed::themeIdentifierFrom($data[$themeKey]);
        }

        if (array_key_exists('websites', $data)) {
            $data['allowed_origins'] = collect($data['websites'] ?? [])
                ->map(fn (string $website) => LibraryEmbed::originFrom($website))
                ->unique()
                ->values()
                ->all();
            unset($data['websites']);
        }

        $libraryEmbed->update($data);
        $libraryEmbed->setRelation('user', $user);

        return JSONResult::success([
            'data' => LibraryEmbedResource::collection([$libraryEmbed]),
        ]);
    }

    /**
     * Removes the given library embed so no website can show it.
     *
     * @param LibraryEmbed $libraryEmbed
     *
     * @return JsonResponse
     */
    public function delete(LibraryEmbed $libraryEmbed): JsonResponse
    {
        $libraryEmbed->delete();

        return JSONResult::success();
    }
}
