<x-error-page code="405" :title="__('Method Not Allowed')" illustration="404">
    {{ __('The :x method is not allowed for this page.', ['x' => request()->method()]) }}
</x-error-page>
