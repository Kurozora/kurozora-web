@props(['kind', 'status'])

@php
    $libraryKind = \App\Enums\UserLibraryKind::fromValue((int) $kind);
@endphp

<x-empty-state
    :image="$libraryKind->emptyLibraryImage()"
    alt="Empty Library"
    :heading="$libraryKind->emptyLibraryHeading()"
    :description="$libraryKind->emptyLibraryDescription($status)"
    {{ $attributes }}
/>
