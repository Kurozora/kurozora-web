@props(['model', 'kind', 'display', 'text', 'isGrouped' => false])

@php
    use App\Enums\LibraryColumn;
    use App\Enums\UserLibraryKind;

    $isOwner = $display->isOwner;
    $hasReminders = $isOwner && LibraryColumn::Reminder()->isApplicable($kind);
    $rating = (float) ($model->mediaRatings->first()?->rating ?? 0);
    $isHidden = $isOwner && (bool) $model->library->first()?->is_hidden;
@endphp

<div class="relative" data-library-item="{{ $model->slug }}" data-library-row>
    <x-library.selection-icon class="flex items-center h-full top-0" style="left: 8px;" :size="22" />

    <div class="flex w-full" data-library-cells>
        @foreach ($display->orderedColumns() as $column)
            <div data-column="{{ $column->value }}">
                @switch ($column->value)
                    @case (LibraryColumn::Title)
                        <div class="flex self-stretch w-full min-w-0 overflow-hidden pl-2 pr-2" style="gap: 12px;" data-library-title>
                            <div class="shrink-0" style="width: 80px;" data-library-poster-only>
                                <x-lockups.media-poster class="w-full" :model="$model" :kind="$kind" variant="library" />
                            </div>

                            <div class="flex flex-col justify-between min-w-0 grow" data-library-metadata>
                                <div class="flex flex-col" style="gap: 3px;">
                                    <p class="leading-tight break-words" data-library-field="title">{{ $model->title }}</p>

                                    <div class="flex" data-library-poster-only>
                                        <x-library.stars :rating="$rating" :is-interactive="$isOwner" />
                                    </div>
                                </div>

                                <div class="flex items-center" style="gap: 6px;" data-library-poster-only>
                                    <x-library.toggle state="favorite" :label="__('Favorite')" on="heart_fill" off="heart" :is-on="$model->is_favorited" :is-interactive="$isOwner" />

                                    @if ($hasReminders)
                                        <x-library.toggle state="reminder" :label="__('Reminder')" on="bell_fill" off="bell" :is-on="$model->is_reminded" is-interactive />
                                    @endif

                                    @if ($isOwner)
                                        @if ($kind === UserLibraryKind::Anime)
                                            <x-library.toggle state="hidden" :label="__('Visibility')" on="eye_slash_fill" off="eye_fill" :is-on="$isHidden" is-interactive />
                                        @endif

                                        <x-library.toggle state="pin" :label="__('Pin')" on="pin_fill" off="pin" is-interactive />
                                    @endif
                                </div>
                            </div>
                        </div>

                        <span class="absolute bottom-0 h-px pointer-events-none" style="background-color: var(--border-color);" data-library-divider="{{ $isGrouped ? 'grouped' : '' }}"></span>
                        @break
                    @case (LibraryColumn::Rating)
                        <div class="flex justify-center w-full">
                            <x-library.stars :rating="$rating" :size="14" :is-interactive="$isOwner" />
                        </div>
                        @break
                    @case (LibraryColumn::Favorite)
                        <div class="flex justify-center w-full">
                            <x-library.toggle state="favorite" :label="__('Favorite')" on="heart_fill" off="heart" :size="13" :is-on="$model->is_favorited" :is-interactive="$isOwner" />
                        </div>
                        @break
                    @case (LibraryColumn::Reminder)
                        <div class="flex justify-center w-full">
                            <x-library.toggle state="reminder" :label="__('Reminder')" on="bell_fill" off="bell" :size="13" :is-on="$model->is_reminded" is-interactive />
                        </div>
                        @break
                    @case (LibraryColumn::Visibility)
                        @if ($kind === UserLibraryKind::Anime)
                            <div class="flex justify-center w-full">
                                <x-library.toggle state="hidden" :label="__('Visibility')" on="eye_slash_fill" off="eye_fill" :size="13" :is-on="$isHidden" is-interactive />
                            </div>
                        @endif
                        @break
                    @case (LibraryColumn::Pin)
                        <div class="flex justify-center w-full">
                            <x-library.toggle state="pin" :label="__('Pin')" on="pin_fill" off="pin" :size="13" is-interactive />
                        </div>
                        @break
                    @case (LibraryColumn::Genres)
                        <p class="w-full pl-2 pr-2 text-xs text-secondary break-words" data-library-genres data-library-text>{{ $text($model, $column) }}</p>
                        @break
                    @default
                        <p class="w-full pl-2 pr-2 text-xs text-secondary truncate" data-library-text>{{ $text($model, $column) }}</p>
                @endswitch
            </div>
        @endforeach
    </div>

    <x-catalog-link class="absolute top-0 left-0 w-full h-full" :model="$model" :aria-label="$model->title" />
</div>
