<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\MediaCollection;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\SignUpRequest;
use App\Models\User;
use Hash;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Random\RandomException;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;

class RegistrationController extends Controller
{
    /**
     * Signup a new user
     *
     * @param SignUpRequest $request
     *
     * @return JsonResponse
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     * @throws FileCannotBeAdded
     * @throws RandomException
     * @throws ValidationException
     */
    public function signUp(SignUpRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Create the user
        try {
            $newUser = User::create([
                'username' => $data['nickname'] ?? $data['username'] ?? User::defaultUsername(),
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
            // Save the uploaded profile image
            $newUser->updateImageMedia(MediaCollection::Profile(), $request->file('profileImage'));
        }

        event(new Registered($newUser));

        // Show a successful response
        return JSONResult::success();
    }
}
