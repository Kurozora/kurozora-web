@props(['user' => null, 'row' => 'sidebar.row'])

<x-dynamic-component :component="$row" :title="__('Explore')" icon="house" :href="route('home')" :active="request()->routeIs('home')" />

<x-dynamic-component :component="$row" name="schedule" :title="__('Schedule')" icon="calendar" :href="route('schedule')" :active="request()->routeIs('schedule')" />

<x-dynamic-component :component="$row" name="charts" :title="__('Charts')" icon="chart_bar" :href="route('charts.index')" :active="request()->routeIs('charts.*')" hidden-by-default />

<x-dynamic-component :component="$row" name="kotodama" :title="__('Kotodama')" icon="gamecontroller" :href="$user ? route('kotodama.daily') : route('kotodama.unlimited')" :active="request()->routeIs('kotodama.*')" />
