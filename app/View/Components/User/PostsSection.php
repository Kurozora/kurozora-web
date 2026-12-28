<?php

namespace App\View\Components\User;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PostsSection extends Component
{
    /**
     * The user whose posts are shown.
     *
     * @var User $user
     */
    public User $user;

    /**
     * The URL that re-renders the section.
     *
     * @var string $refreshUrl
     */
    public string $refreshUrl;

    /**
     * Create a new component instance.
     *
     * @param User $user
     */
    public function __construct(User $user)
    {
        $this->user = $user;
        $this->refreshUrl = route('profile.section', [$user, 'posts', 'fmc' => request()->query('fmc')], false);
    }

    /**
     * Whether the component should be rendered.
     *
     * @return bool
     */
    public function shouldRender(): bool
    {
        $authUser = auth()->user();

        return $authUser?->is($this->user) || $this->user->posts()
            ->withinAudienceOf($authUser)
            ->exists();
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.user.posts-section');
    }
}
