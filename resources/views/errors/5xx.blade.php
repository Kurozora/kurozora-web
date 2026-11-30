<x-error-page :code="$exception->getStatusCode()" :title="__(\Symfony\Component\HttpFoundation\Response::$statusTexts[$exception->getStatusCode()] ?? 'Error')" illustration="500">
    {{ __('No worries, it’s just the server dying. The crack team has been dispatched to bring it back to health.') }}
</x-error-page>
