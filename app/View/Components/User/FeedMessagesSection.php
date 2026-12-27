<?php

namespace App\View\Components\User;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class FeedMessagesSection extends Component
{
    /**
     * The user whose feed messages are shown.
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
        $this->refreshUrl = route('profile.section', [$user, 'feed-messages', 'fmc' => request()->query('fmc')], false);
    }

    /**
     * Whether the component should be rendered.
     *
     * @return bool
     */
    public function shouldRender(): bool
    {
        return $this->user->feedMessages()
            ->withinAudienceOf(auth()->user())
            ->exists();
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.user.feed-messages-section');
    }
}
