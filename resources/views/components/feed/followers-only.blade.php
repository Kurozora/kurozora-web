<span {{ $attributes->merge(['class' => 'relative shrink-0 text-secondary']) }} title="{{ __('Only followers can see this post') }}">
    @svg(\App\Enums\PostAudience::Followers()->symbol(), 'fill-current', ['width' => '14', 'aria-hidden' => 'true'])
    <span class="sr-only">{{ __('Only followers can see this post') }}</span>
</span>
