<?php

namespace App\Http\Controllers\Web\Invitation;

use App\Events\Invited;
use App\Models\User;
use App\Services\EntitlementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FamilyInviteController
{
    /**
     * Show the invitation to join a family.
     *
     * @param Request $request
     *
     * @return View
     */
    public function show(Request $request): View
    {
        $parent = User::with(['media'])
            ->findOrFail($request->route('id'));

        return view('auth.family-invite', [
            'parent' => $parent,
            'refusal' => $this->refusal($request, $parent),
        ]);
    }

    /**
     * Accept the invitation to join a family.
     *
     * @param Request $request
     *
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $parent = User::findOrFail($request->route('id'));

        if ($this->refusal($request, $parent) !== null) {
            return redirect()->to($request->fullUrl());
        }

        $user->forceFill([
            'parent_id' => $parent->id,
        ])->save();

        EntitlementService::refreshFlags($user);

        event(new Invited($user));

        session()->flash('success', __('You’ve joined :x’s family!', ['x' => $parent->username]));

        return to_route('home');
    }

    /**
     * Get the reason the signed-in user can't join the parent's family, if any.
     *
     * @param Request $request
     * @param User    $parent
     *
     * @return string|null
     */
    private function refusal(Request $request, User $parent): ?string
    {
        $user = $request->user();

        return match (true) {
            !hash_equals(sha1($user->getEmailForVerification()), (string) $request->route('hash')) => __('This invitation was sent to another account. Sign in with that account to join the family.'),
            $user->parent_id === $parent->id => __('You’re already in :x’s family.', ['x' => $parent->username]),
            $user->is($parent) || $parent->parent_id !== null => __('This invitation is no longer valid.'),
            $user->parent_id !== null => __('You’re already in a family. Ask your parent or guardian to disconnect your account first.'),
            User::where('parent_id', '=', $user->id)->exists() => __('You can’t join a family while you have child accounts of your own.'),
            User::where('parent_id', '=', $parent->id)->count() >= User::MAX_CHILDREN => __(':x’s family is full.', ['x' => $parent->username]),
            default => null,
        };
    }
}
