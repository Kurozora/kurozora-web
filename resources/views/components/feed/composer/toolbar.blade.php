@props(['isReply' => false])

<div {{ $attributes->merge(['class' => 'flex grow gap-2 min-w-0 overflow-x-auto no-scrollbar']) }} role="toolbar" aria-label="{{ __('Formatting') }}" data-composer-toolbar wire:ignore x-init="pageToolbar($el)" x-on:scroll="fadeToolbar($el)">
    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Add GIF') }}" aria-label="{{ __('Add GIF') }}" data-picker-trigger x-bind:disabled="!canAttach('gif')" x-on:click="togglePicker('gifs', $event.currentTarget)">
        @svg('gif', 'fill-current shrink-0', ['width' => '20'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Add sticker') }}" aria-label="{{ __('Add sticker') }}" data-picker-trigger data-composer-stickers x-on:click="togglePicker('stickers', $event.currentTarget)">
        @svg('face_smiling_square_inverse', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Add emoji') }}" aria-label="{{ __('Add emoji') }}" data-picker-trigger x-on:click="togglePicker('emoji', $event.currentTarget)">
        @svg('face_smiling_inverse', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Add poll') }}" aria-label="{{ __('Add poll') }}" x-bind:disabled="!canAttach('poll')" x-on:click="togglePoll()">
        @svg('chart_bar', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Add card') }}" aria-label="{{ __('Add card') }}" aria-haspopup="dialog" x-bind:disabled="!canAttach('card')" x-on:click="showCards($event.currentTarget)">
        @svg('rectangle_stack_fill', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Tier Lists and Grids') }}" aria-label="{{ __('Tier Lists and Grids') }}" aria-haspopup="menu" aria-expanded="false" data-composer-board-trigger x-bind:disabled="!canAttach('board')" x-on:click="showBoardKinds($event.currentTarget)">
        @svg('rectangle_grid_3x2_fill', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Mark as spoiler') }}" aria-label="{{ __('Mark as spoiler') }}" aria-haspopup="dialog" x-bind:aria-pressed="isSpoiler" x-bind:style="isSpoiler && { backgroundColor: 'var(--tint-color)', color: '#fff' }" x-on:click="showSpoiler($event.currentTarget)">
        @svg('eye_slash_fill', 'fill-current shrink-0', ['width' => '18'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0 {{ $isReply ? 'sm:hidden' : '' }}" tabindex="0" title="{{ __('Watch Together') }}" aria-label="{{ __('Watch Together') }}" aria-haspopup="dialog" x-bind:disabled="!canAttach('room')" x-on:click="showRoom($event.currentTarget)">
        @svg('tv', 'fill-current shrink-0', ['width' => '18'])
    </x-circle-button>

    @unless ($isReply)
        <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Quote a post') }}" aria-label="{{ __('Quote a post') }}" aria-haspopup="dialog" x-bind:disabled="!canQuote" x-bind:style="quote !== null && canQuote && { backgroundColor: 'var(--tint-color)', color: '#fff' }" x-on:click="openQuotes($event.currentTarget)">
            @svg('quote_closing','fill-current shrink-0', ['width' => '16'])
        </x-circle-button>
    @endunless

    <x-circle-button type="button" class="shrink-0 {{ $isReply ? 'sm:hidden' : '' }}" tabindex="0" title="{{ __('Schedule post') }}" aria-label="{{ __('Schedule post') }}" aria-haspopup="dialog" data-schedule-trigger x-bind:disabled="hasRoom" x-on:click="showSchedule($event.currentTarget)">
        @svg('calendar', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Make text bold') }}" aria-label="{{ __('Make text bold') }}" aria-keyshortcuts="Meta+B Control+B" x-on:mousedown.prevent x-on:click="insertWrappedText('**')">
        @svg('bold', 'fill-current shrink-0', ['width' => '14'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Make text italic') }}" aria-label="{{ __('Make text italic') }}" aria-keyshortcuts="Meta+I Control+I" x-on:mousedown.prevent x-on:click="insertWrappedText('_')">
        @svg('italic', 'fill-current shrink-0', ['width' => '14'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Underline text') }}" aria-label="{{ __('Underline text') }}" aria-keyshortcuts="Meta+U Control+U" x-on:mousedown.prevent x-on:click="insertWrappedText('__')">
        @svg('underline', 'fill-current shrink-0', ['width' => '14'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Strike through text') }}" aria-label="{{ __('Strike through text') }}" aria-keyshortcuts="Meta+S Control+S" x-on:mousedown.prevent x-on:click="insertWrappedText('~~')">
        @svg('strikethrough', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Format text as code') }}" aria-label="{{ __('Format text as code') }}" x-on:mousedown.prevent x-on:click="insertWrappedText('`')">
        @svg('code', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button
        type="button"
        class="shrink-0"
        style="touch-action: manipulation; -webkit-touch-callout: none;"
        tabindex="0"
        title="{{ __('Add list') }}"
        aria-label="{{ __('Add list') }}"
        aria-haspopup="menu"
        aria-expanded="false"
        x-on:mousedown.prevent
        x-on:pointerdown="holdListButton($event.currentTarget)"
        x-on:pointerup="releaseListButton()"
        x-on:pointerleave="releaseListButton()"
        x-on:pointercancel="releaseListButton()"
        x-on:contextmenu.prevent="releaseListButton(); showLists($event.currentTarget)"
        x-on:click="onListButtonClick($event.currentTarget)"
    >
        <span x-show="shownListStyle === null">
            @svg('list_bullet', 'fill-current shrink-0', ['width' => '16'])
        </span>

        @foreach (['bulleted' => 'list_bullet_badge_ellipsis', 'dashed' => 'list_dash_badge_ellipsis', 'numbered' => 'list_number_badge_ellipsis'] as $style => $icon)
            <span style="display: none;" x-show="shownListStyle === '{{ $style }}'">
                @svg($icon, 'fill-current shrink-0', ['width' => '16'])
            </span>
        @endforeach
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Add checklist') }}" aria-label="{{ __('Add checklist') }}" x-on:mousedown.prevent x-on:click="toggleChecklist()">
        @svg('checklist', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Add table') }}" aria-label="{{ __('Add table') }}" x-on:mousedown.prevent x-on:click="insertTable({{ Js::from(__('Column 1')) }}, {{ Js::from(__('Column 2')) }})">
        @svg('tablecells', 'fill-current shrink-0', ['width' => '16'])
    </x-circle-button>

    <x-circle-button type="button" class="shrink-0" tabindex="0" title="{{ __('Add link') }}" aria-label="{{ __('Add link') }}" aria-haspopup="menu" aria-expanded="false" x-on:mousedown.prevent="saveSelection()" x-on:click="showLinkMenu($event.currentTarget)">
        @svg('link', 'fill-current shrink-0', ['width' => '14'])
    </x-circle-button>
</div>
