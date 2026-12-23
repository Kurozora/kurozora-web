@props(['card', 'textSaveArguments' => null])

@php
    $isTextEditable = $textSaveArguments !== null && ($card['isTextEditable'] ?? false);
    $isTextRequired = $card['isTextRequired'] ?? false;
@endphp

<article
    {{ $attributes->merge(['class' => 'flex flex-col gap-3 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-xl']) }}
    @if ($isTextEditable)
        data-unsaved-changes="false"
        data-unsaved-changes-live
        x-bind:data-unsaved-changes="isEditing && editedText.trim() !== originalText.trim() ? 'true' : 'false'"
        x-data="{
            isEditing: false,
            isSaving: false,
            originalText: '',
            editedText: '',
            editorHeight: null,
            get isSaveDisabled() {
                return this.isSaving || this.editedText.trim() === this.originalText.trim() || (@js($isTextRequired) && this.editedText.trim() === '')
            },
            startEditing() {
                this.editorHeight = this.$refs.text.offsetHeight + 'px'
                this.originalText = this.$refs.text.dataset.text
                this.editedText = this.originalText
                this.isEditing = true
                this.$nextTick(() => this.$refs.editor.focus())
            },
            save() {
                if (this.isSaveDisabled) {
                    return
                }

                this.isSaving = true
                this.$wire.$call('saveText', ...@js($textSaveArguments), this.editedText)
                    .then((isSaved) => this.isEditing = isSaved !== true)
                    .finally(() => this.isSaving = false)
            },
        }"
    @endif
>
    <header class="flex items-center gap-3">
        <x-user.avatar class="w-10 h-10" :user="$card['user']" />

        <div class="flex flex-col flex-1 min-w-0">
            @if ($card['user'] === null)
                <p class="font-semibold">{{ __('Deleted account') }}</p>
            @else
                <a class="font-semibold break-words hover:underline" href="{{ route('staff.users.show', $card['user']) }}" wire:navigate>{{ $card['user']->username }}</a>
            @endif

            <p class="text-xs text-secondary">
                @if ($card['user'] !== null)
                    {{ '@' . $card['user']->slug }} ·
                @endif
                <time datetime="{{ $card['createdAt']?->toIso8601String() }}" title="{{ $card['createdAt']?->toDayDateTimeString() }}">{{ $card['createdAt']?->diffForHumans() }}</time>
            </p>
        </div>

        @if ($card['openReports'] > 0)
            <span class="shrink-0 pt-1 pb-1 pl-2.5 pr-2.5 bg-tertiary text-xs text-red-500 rounded-full">{{ trans_choice('{1} Reported once|[2,*] Reported :count times', $card['openReports']) }}</span>
        @endif
    </header>

    @if ($isTextEditable)
        <div class="flex flex-col gap-1">
            <p @class(['whitespace-pre-line break-words', 'text-secondary' => blank($card['text'])]) data-text="{{ $card['text'] }}" x-ref="text" x-show="!isEditing">{{ filled($card['text']) ? $card['text'] : __('No text') }}</p>

            <textarea
                class="block w-full pt-0 pb-0 pl-0 pr-0 [font:inherit] bg-transparent border-0 rounded-xs shadow-none resize-none outline-2 outline-offset-4 outline-tint focus:ring-0"
                aria-label="{{ __('Text') }}"
                placeholder="{{ $isTextRequired ? __('Text') : __('No text') }}"
                x-ref="editor"
                x-show="isEditing"
                x-cloak
                x-model="editedText"
                x-bind:style="{ height: editorHeight }"
                x-on:keydown.escape.prevent="isEditing = false"
                x-on:keydown.meta.enter.prevent="save()"
                x-on:keydown.ctrl.enter.prevent="save()"
            ></textarea>

            @error('text')
                <p class="text-sm text-red-500" x-show="isEditing">{{ $message }}</p>
            @enderror
        </div>
    @elseif (filled($card['text']))
        <p class="whitespace-pre-line break-words">{{ $card['text'] }}</p>
    @endif

    @if (!empty($card['facts']))
        <p class="text-sm text-secondary">{{ implode(' · ', $card['facts']) }}</p>
    @endif

    @if ($card['context'] !== null)
        <a class="flex items-center gap-3 pt-2 pb-2 pl-2 pr-3 bg-tertiary rounded-lg hover:opacity-90" href="{{ $card['context']['url'] }}" wire:navigate>
            <x-edit.thumbnail :url="$card['context']['image']" :shape="$card['context']['shape'] ?? 'poster'" :is-blurred="$card['context']['isNSFW'] ?? false" />

            <span class="flex flex-col flex-1 min-w-0">
                <span class="flex flex-wrap items-center gap-x-2 text-sm break-words">
                    {{ $card['context']['label'] }}

                    @if ($card['context']['isNSFW'] ?? false)
                        <x-staff.nsfw-badge />
                    @endif
                </span>
                <span class="text-xs text-secondary break-words">{{ $card['context']['detail'] }}</span>
            </span>

            <span class="shrink-0 text-secondary">
                @svg('chevron_forward', 'fill-current', ['width' => 12])
            </span>
        </a>
    @endif

    <footer class="flex flex-wrap items-center gap-x-3 gap-y-2 pt-1 text-sm">
        {{ $toggles ?? '' }}

        <span class="flex-1"></span>

        @if ($isTextEditable)
            <span class="contents" x-show="!isEditing">
                <button type="button" class="text-tint cursor-pointer hover:underline" x-on:click="startEditing()">{{ __('Edit Text') }}</button>

                {{ $actions ?? '' }}
            </span>

            <span class="contents" x-show="isEditing" x-cloak>
                @unless ($isTextRequired)
                    <button type="button" class="text-red-500 cursor-pointer hover:underline disabled:opacity-40 disabled:cursor-default disabled:no-underline" x-bind:disabled="editedText === ''" x-on:click="editedText = ''; $refs.editor.focus()">{{ __('Clear') }}</button>
                @endunless

                <button type="button" class="text-tint cursor-pointer hover:underline" x-on:click="isEditing = false">{{ __('Cancel') }}</button>
                <button type="button" class="font-semibold text-tint cursor-pointer hover:underline disabled:opacity-40 disabled:cursor-default disabled:no-underline" x-bind:disabled="isSaveDisabled" x-on:click="save()">{{ __('Save') }}</button>
            </span>
        @else
            {{ $actions ?? '' }}
        @endif
    </footer>
</article>
