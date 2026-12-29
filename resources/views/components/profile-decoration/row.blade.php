@props(['kind', 'property', 'title', 'decorations' => []])

<div
    x-data="{
        decorations: {{ Js::from((object) $decorations) }},
        get decoration() {
            return this.decorations[this.$wire.state.{{ $property }}] ?? null
        },
    }"
>
    <p class="font-medium text-sm text-secondary">{{ $title }}</p>

    <div class="mt-1 bg-secondary border border-primary rounded-lg overflow-hidden">
        <x-settings.row
            style="height: 5rem;"
            :title="__('None')"
            aria-haspopup="dialog"
            data-decoration-row="{{ $kind }}"
            x-on:click="$dispatch('choose-profile-decoration', { kind: '{{ $kind }}' })"
        >
            <x-slot:icon>
                <span class="relative flex items-center justify-center shrink-0 bg-tertiary rounded-lg overflow-hidden" style="width: 56px; height: 56px;" aria-hidden="true">
                    <span x-show="! decoration" x-cloak>
                        @svg('nosign', 'fill-current', ['width' => 20])
                    </span>

                    <template x-if="decoration">
                        @if ($kind === 'profile')
                            <span class="relative bg-secondary rounded-full" style="width: 40px; height: 40px;">
                                <x-user.decoration expression="decoration" />
                            </span>
                        @else
                            <span class="absolute inset-0">
                                <span class="absolute top-0 left-0 w-full bg-tint overflow-hidden" style="height: 28px;">
                                    <x-profile-decoration.artwork class="w-full h-full object-cover" expression="decoration" style="object-position: top;" />
                                </span>
                                <span class="absolute bg-secondary rounded-full" style="left: 6px; top: 20px; width: 16px; height: 16px;"></span>
                                <span class="absolute bg-secondary rounded-full" style="left: 6px; top: 41px; width: 24px; height: 4px;"></span>
                                <span class="absolute bg-secondary rounded-full" style="left: 6px; top: 48px; width: 40px; height: 4px;"></span>
                            </span>
                        @endif
                    </template>

                    <span class="absolute inset-0"></span>
                </span>
            </x-slot:icon>

            <span x-text="decoration?.name ?? {{ Js::from(__('None')) }}">{{ __('None') }}</span>
        </x-settings.row>
    </div>
</div>
