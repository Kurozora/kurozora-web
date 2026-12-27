<x-settings-layout active="motion" :page-title="__('Motion')" header-image="motion" :header-description="__('Control animations and visual effects throughout :x.', ['x' => config('app.name')])">
    <div class="xl:safe-area-inset" data-motion-settings>
        <div class="flex flex-col gap-2 pl-4 pr-4">
            <x-settings.section>
                <div class="flex items-center h-11 pl-4 pr-4">
                    <x-checkbox :trailing="true" data-reduce-motion-checkbox>{{ __('Reduce Motion') }}</x-checkbox>
                </div>

                <x-settings.separator />

                <div class="flex items-center h-11 pl-4 pr-4">
                    <x-checkbox :trailing="true" checked data-reduce-motion-sync-checkbox>{{ __('Sync With Device Settings') }}</x-checkbox>
                </div>
            </x-settings.section>

            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Reduce the intensity of animations, and motion effects throughout Kurozora.') }}</p>
        </div>
    </div>
</x-settings-layout>
