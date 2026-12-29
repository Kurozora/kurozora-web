@props(['decoration' => null, 'expression' => null])

<x-profile-decoration.artwork
    :decoration="$decoration"
    :expression="$expression"
    :animated="true"
    {{ $attributes->merge(['class' => 'w-full h-full object-cover']) }}
    style="object-position: top;"
/>
