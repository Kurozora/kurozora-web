@props(['submit' => null, 'padded'])

<div {{ $attributes->merge(['class' => 'md:grid md:grid-cols-3 md:gap-6']) }}>
    <x-section-title>
        <x-slot:title>
            {{ $title }}
        </x-slot:title>

        <x-slot:description>
            {{ $description }}
        </x-slot:description>
    </x-section-title>

    <div class="mt-5 md:mt-0 md:col-span-2">
        <form @if ($submit) wire:submit="{{ $submit }}" @else x-data x-on:submit.prevent @endif>
            @csrf

            <div class="bg-primary shadow-sm shadow-primary overflow-hidden rounded-md">
                @if (isset($header))
                    <div>
                        {{ $header }}
                    </div>
                @endif

                <div class="pt-4 pr-4 pb-4 pl-4 sm:p-6">
                    <div class="grid grid-cols-6 gap-6">
                        {{ $form }}
                    </div>
                </div>

                @if (isset($actions))
                    <div class="flex items-center justify-end pl-4 pr-4 py-3 bg-secondary text-right">
                        {{ $actions }}
                    </div>
                @endif
            </div>
        </form>
    </div>
</div>
