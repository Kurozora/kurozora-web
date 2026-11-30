<div class="pt-4 pb-6">
    <section class="xl:safe-area-inset">
        <div class="pl-4 pr-4">
            <x-purchase.header
                :primary="__(':x Tip Jar', ['x' => config('app.name')])"
                :secondary="$headerSecondary"
            />

            <p class="pb-6 text-sm text-secondary text-center max-w-2xl mx-auto">
                {{ __('Purchases are made in the :x app.', ['x' => config('app.name')]) }}
                <x-simple-link href="{{ config('app.ios.store_url') }}" target="_blank">{{ str(__('Get the App'))->lower()->ucfirst() }}</x-simple-link>
            </p>
        </div>
    </section>

    <section class="xl:safe-area-inset">
        <div class="flex flex-col gap-2 pl-4 pr-4">
            @foreach ($tipRows as $tipRow)
                <x-purchase.button-row
                    :emoji="$tipRow['emoji']"
                    :primary="$tipRow['name']"
                    :secondary="$tipRow['secondary']"
                >
                    <x-link-button href="{{ config('app.ios.store_url') }}" target="_blank">{{ $tipRow['buttonLabel'] }}</x-link-button>
                </x-purchase.button-row>
            @endforeach
        </div>
    </section>

    <section class="pt-6 xl:safe-area-inset">
        <div class="flex flex-wrap gap-4 justify-between pl-4 pr-4">
            @foreach ($features as $productFeature)
                <x-purchase.feature-card
                    class="w-64 md:w-80 flex-grow"
                    :image="$productFeature['image']"
                    :title="$productFeature['title']"
                    :description="$productFeature['description']"
                />
            @endforeach

            <div class="w-64 md:w-80 flex-grow"></div>
            <div class="w-64 md:w-80 flex-grow"></div>
            <div class="w-64 md:w-80 flex-grow"></div>
            <div class="w-64 md:w-80 flex-grow"></div>
        </div>
    </section>

    <section class="xl:safe-area-inset">
        <div class="pl-4 pr-4">
            <x-purchase.footer>
                <x-link-button class="whitespace-nowrap" href="{{ config('app.ios.store_url') }}" target="_blank">
                    {{ __('Restore Purchase') }}
                </x-link-button>
            </x-purchase.footer>
        </div>
    </section>
</div>
