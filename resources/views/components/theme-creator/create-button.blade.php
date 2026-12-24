@php
    $user = auth()->user();
    $isPaid = $user && ($user->is_pro || $user->is_subscribed);
    $hasCustomThemes = $isPaid && $user->customAppThemes->isNotEmpty();
@endphp

@unless ($hasCustomThemes)
    @if ($user === null)
        <x-link-button href="{{ route('sign-in') }}" wire:navigate>{{ __('Make It Yours') }}</x-link-button>
    @elseif ($isPaid)
        <x-button type="button" onclick="window.dispatchEvent(new CustomEvent('theme-creator-open'))">{{ __('Make It Yours') }}</x-button>
    @else
        <x-button type="button" data-subscription-sheet="{{ json_encode(['title' => __('Dynamic Themes'), 'message' => __('Choose from a range of themes to create a look that reflects your personality and style.'), 'tipJarEnabled' => true]) }}">{{ __('Make It Yours') }}</x-button>
    @endif
@endunless
