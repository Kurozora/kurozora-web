@props(['decoration' => null, 'expression' => null, 'animated' => false, 'hasStatus' => false])

<x-profile-decoration.artwork
    :decoration="$decoration"
    :expression="$expression"
    :animated="$animated"
    {{ $attributes->merge(['class' => 'absolute']) }}
    style="top: -10%; left: -10%; width: 120%; height: 120%; max-width: none; {{ $hasStatus ? 'mask: url(#svg-mask-decoration-status-80);' : '' }}"
/>
