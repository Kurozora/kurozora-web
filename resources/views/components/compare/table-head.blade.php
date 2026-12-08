@props(['services'])

<colgroup>
    <col class="w-32 md:w-64">

    @foreach ($services as $service)
        <col class="w-32 md:w-40">
    @endforeach
</colgroup>

<thead>
    <tr>
        <th scope="col" class="sticky left-0 z-10 bg-secondary pl-4 pr-4 pt-3 pb-3 text-left font-semibold"></th>

        @foreach ($services as $service)
            <th scope="col" class="{{ $loop->first ? 'sticky left-32 md:left-64 z-10 border-r border-primary text-tint' : '' }} bg-secondary pl-4 pr-4 pt-3 pb-3 text-center font-semibold">
                {{ $service['name'] }}

                @if (!empty($service['note']))
                    <p class="text-xs text-secondary font-normal">{{ $service['note'] }}</p>
                @endif
            </th>
        @endforeach
    </tr>
</thead>
