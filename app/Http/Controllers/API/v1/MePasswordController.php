<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class MePasswordController extends Controller
{
    /**
     * Changes the authenticated user's password.
     *
     * @param UpdatePasswordRequest $request
     *
     * @return JsonResponse
     */
    public function update(UpdatePasswordRequest $request): JsonResponse
    {
        auth()->user()->forceFill([
            'password' => Hash::make($request->validated('new_password')),
        ])->save();

        return JSONResult::success();
    }
}
