<x-error-page :code="$exception->getStatusCode()" :title="__(\Symfony\Component\HttpFoundation\Response::$statusTexts[$exception->getStatusCode()] ?? 'Error')" illustration="404">
    {{ __('This request took a wrong turn somewhere in the desert.') }}
</x-error-page>
