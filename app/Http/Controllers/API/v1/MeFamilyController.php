<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\MediaCollection;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmIdentityRequest;
use App\Http\Requests\InviteChildRequest;
use App\Http\Requests\UpdateChildRequest;
use App\Http\Requests\Web\SignUpRequest;
use App\Http\Resources\UserResourceBasic;
use App\Models\User;
use App\Notifications\InviteToFamilyEmail;
use App\Services\EntitlementService;
use Hash;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;

class MeFamilyController extends Controller
{
    /**
     * Returns the authenticated user's child accounts.
     *
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $children = $user->children()
            ->withProfileEagerLoad($user)
            ->with(['settings'])
            ->get();

        return JSONResult::success([
            'data' => $children->map(fn (User $child) => UserResourceBasic::make($child)->includingSettings()),
        ]);
    }

    /**
     * Creates a child account for the authenticated user.
     *
     * @param SignUpRequest $request
     *
     * @return JsonResponse
     * @throws FileCannotBeAdded
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     * @throws ValidationException
     */
    public function create(SignUpRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $child = User::create([
                'parent_id' => $request->user()->id,
                'username' => $data['nickname'] ?? $data['username'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'can_change_username' => false,
                'tv_rating' => 4
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if (!str_contains($exception->errorInfo[2] ?? '', 'email')) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'email' => __('validation.unique', ['attribute' => 'email']),
            ]);
        }

        if ($request->hasFile('profileImage') &&
            $request->file('profileImage')->isValid()) {
            $child->updateImageMedia(MediaCollection::Profile(), $request->file('profileImage'));
        }

        EntitlementService::refreshFlags($child);

        event(new Registered($child));

        return $this->childResponse($request, $child->refresh());
    }

    /**
     * Invites the account with the given email to the authenticated user's family.
     *
     * @param InviteChildRequest $request
     *
     * @return JsonResponse
     */
    public function invite(InviteChildRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $invitee = User::where('email', '=', $data['email'])
            ->where('id', '!=', $user->id)
            ->first();

        if ($invitee) {
            $invitee->notify(new InviteToFamilyEmail($user));
        }

        return JSONResult::success();
    }

    /**
     * Updates the preferences of a child account.
     *
     * @param UpdateChildRequest $request
     * @param User               $user
     *
     * @return JsonResponse
     */
    public function update(UpdateChildRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('preferredLanguage', $data)) {
            $user->language_id = $data['preferredLanguage'];
        }

        if (array_key_exists('preferredTVRating', $data)) {
            $user->tv_rating = (int) $data['preferredTVRating'];
        }

        if (array_key_exists('preferredTimezone', $data)) {
            $user->timezone = (string) $data['preferredTimezone'];
        }

        $user->save();

        if (array_key_exists('ratingStyle', $data)) {
            $user->settings()
                ->firstOrCreate()
                ->update([
                    'rating_style' => (int) $data['ratingStyle']
                ]);
        }

        return $this->childResponse($request, $user);
    }

    /**
     * Disconnects a child account from the authenticated user's family.
     *
     * @param ConfirmIdentityRequest $request
     * @param User                   $user
     *
     * @return JsonResponse
     */
    public function disconnect(ConfirmIdentityRequest $request, User $user): JsonResponse
    {
        $user->update([
            'parent_id' => null
        ]);

        EntitlementService::refreshFlags($user);

        return JSONResult::success();
    }

    /**
     * Returns the child account with its preferences.
     *
     * @param Request $request
     * @param User    $child
     *
     * @return JsonResponse
     */
    private function childResponse(Request $request, User $child): JsonResponse
    {
        $child->loadProfileEagerLoad($request->user())
            ->load(['settings']);

        return JSONResult::success([
            'data' => [
                UserResourceBasic::make($child)
                    ->includingSettings()
            ]
        ]);
    }
}
