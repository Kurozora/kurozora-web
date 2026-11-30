<x-error-page code="503" :title="__('Service Unavailable')" illustration="503">
    @if (app()->isDownForMaintenance())
        {{ __(':x is currently under maintenance. All services will be available shortly. If this continues for more than an hour, you can follow the status on Twitter.', ['x' => config('app.name')]) }}

        <x-slot:action>
            <x-link-button href="{{ config('social.twitter.url') }}">
                {{ __('Go to Twitter') }}
            </x-link-button>
        </x-slot:action>
    @else
        @if (!app()->isProduction() && isset($exception) && $exception instanceof PDOException)
            <x-slot:note>
                <p class="text-secondary text-2xl md:text-3xl font-light mb-8 leading-normal">{{ implode(' ', $exception->errorInfo ?? [$exception->getCode(), $exception->getMessage()]) }}</p>
            </x-slot:note>
        @endif

        {{ __('Our crack team is on the ca… couch. O-oh dear…') }}
    @endif
</x-error-page>
