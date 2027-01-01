<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class SearchCriteria
{
    /**
     * The search string.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * The selected index letter.
     *
     * @var string $letter
     */
    public string $letter = '';

    /**
     * The slug of the selected search type, empty for all.
     *
     * @var string $type
     */
    public string $type = '';

    /**
     * The key of the selected search type.
     *
     * @var int|string|null $typeValue
     */
    public int|string|null $typeValue = null;

    /**
     * The number of results per page.
     *
     * @var int $perPage
     */
    public int $perPage = 25;

    /**
     * The filterable attributes with their selected values.
     *
     * @var array $filter
     */
    public array $filter = [];

    /**
     * The orderable attributes with their selected directions.
     *
     * @var array $order
     */
    public array $order = [];

    /**
     * The selectable search types keyed by their value.
     *
     * @var array $searchTypes
     */
    public array $searchTypes = [];

    /**
     * The slug of the search type selected when the query string names none.
     *
     * @var string $defaultType
     */
    public string $defaultType = '';

    /**
     * Builds the criteria the query string of the given request describes.
     *
     * @param Request $request
     * @param array   $filters
     * @param array   $orders
     * @param array   $searchTypes
     * @param string  $defaultType
     *
     * @return self
     */
    public static function fromRequest(Request $request, array $filters = [], array $orders = [], array $searchTypes = [], string $defaultType = ''): self
    {
        $criteria = new self();
        $criteria->search = trim($request->string('q')->value());
        $criteria->searchTypes = $searchTypes;
        $criteria->defaultType = $defaultType;
        $criteria->setLetter($request->string('letter')->value());
        $criteria->setType($request->string('type')->value());
        $criteria->setPerPage($request->integer('perPage', 25));
        $criteria->setFilter($searchTypes === [] ? self::withParameters($filters, $request) : $filters, $request->input('filter'));
        $criteria->setOrder($orders, $request->input('order'));

        return $criteria;
    }

    /**
     * Whether a search, order, filter, type or letter narrows the results.
     *
     * @return bool
     */
    public function isSearching(): bool
    {
        return $this->isNarrowing() || $this->isOrdering();
    }

    /**
     * Whether a search, filter, type or letter leaves out results.
     *
     * @return bool
     */
    public function isNarrowing(): bool
    {
        return $this->search !== '' || $this->typeValue !== null || $this->letter !== '' || $this->isFiltering();
    }

    /**
     * Whether an ordering is applied.
     *
     * @return bool
     */
    public function isOrdering(): bool
    {
        return collect($this->order)->contains('selected', '!=', null);
    }

    /**
     * Whether a filter is applied.
     *
     * @return bool
     */
    public function isFiltering(): bool
    {
        return collect($this->filter)->contains('selected', '!=', null);
    }

    /**
     * Whether the results come from the search engine.
     *
     * @return bool
     */
    public function needsSearch(): bool
    {
        return $this->search !== '' || !empty(array_filter($this->wheres())) || !empty($this->orders());
    }

    /**
     * The orders the selected directions describe.
     *
     * @return array
     */
    public function orders(): array
    {
        $orders = [];

        foreach ($this->order as $attribute => $order) {
            if (empty($order['selected'])) {
                continue;
            }

            $orders[] = [
                'column' => str_replace(':', '.', $attribute),
                'direction' => $order['selected'],
            ];
        }

        return $orders;
    }

    /**
     * The comparisons, the kept values and the left out values the selection describes.
     *
     * @return array
     */
    public function wheres(): array
    {
        $wheres = [];
        $whereIns = [];
        $whereNotIns = [];

        foreach ($this->filter as $attribute => $filter) {
            if ($attribute === 'library_status' || $attribute === 'character') {
                continue;
            }

            $selected = $filter['selected'];

            if ($selected === null) {
                continue;
            }

            $attribute = str_replace(':', '.', $attribute);

            if ($filter['type'] === 'multiselect') {
                if (!empty($selected['include'])) {
                    $whereIns[$attribute] = $selected['include'];
                }

                if (!empty($selected['exclude'])) {
                    $whereNotIns[$attribute] = $selected['exclude'];
                }

                continue;
            }

            // Indexes store flags as booleans or as numbers.
            if ($filter['type'] === 'bool') {
                $whereIns[$attribute] = [(bool) $selected, (int) $selected];
                continue;
            }

            $wheres[$attribute] = match ($filter['type']) {
                'date' => Carbon::createFromFormat('Y-m-d', $selected)
                    ?->setTime(0, 0)
                    ->timestamp,
                'day' => (int) $selected,
                'double' => number_format($selected, 2, '.', ''),
                'duration' => ['<=', (int) $selected],
                'range' => $this->rangeComparison($selected),
                default => $selected,
            };
        }

        return [$wheres, $whereIns, $whereNotIns];
    }

    /**
     * The library statuses the results are limited to.
     *
     * @return array
     */
    public function libraryStatuses(): array
    {
        return $this->filter['library_status']['selected']['include'] ?? [];
    }

    /**
     * The library statuses the results leave out.
     *
     * @return array
     */
    public function excludedLibraryStatuses(): array
    {
        return $this->filter['library_status']['selected']['exclude'] ?? [];
    }

    /**
     * The choices of the applied filters in the order the filters offer them.
     *
     * @return array[]
     */
    public function chips(): array
    {
        $applied = array_filter($this->filter, fn (array $filter) => $filter['selected'] !== null);

        if ($applied === []) {
            return [];
        }

        $ambiguousTitles = collect($this->filter)
            ->flatMap(fn (array $filter) => collect($filter['options'] ?? [])->map(fn ($option) => __((string) $option))->values())
            ->duplicates();
        $chips = [];

        foreach ($applied as $key => $filter) {
            if ($filter['type'] !== 'multiselect') {
                $chips[] = [
                    'name' => 'filter[' . $key . ']',
                    'value' => $filter['selected'],
                    'title' => $this->selectedTitle($filter),
                    'filterTitle' => $filter['type'] === 'duration' ? null : $filter['title'],
                    'isExcluded' => false,
                ];
                continue;
            }

            foreach ($filter['options'] as $value => $option) {
                $isExcluded = in_array((string) $value, $filter['selected']['exclude'], true);

                if (!$isExcluded && !in_array((string) $value, $filter['selected']['include'], true)) {
                    continue;
                }

                $title = __((string) $option);
                $chips[] = [
                    'name' => 'filter[' . $key . '][]',
                    'value' => (string) $value,
                    'title' => $title,
                    'filterTitle' => isset($filter['section']) || $ambiguousTitles->contains($title) ? $filter['title'] : null,
                    'isExcluded' => $isExcluded,
                ];
            }
        }

        return $chips;
    }

    /**
     * The name of the single choice of a filter.
     *
     * @param array $filter
     *
     * @return string
     */
    protected function selectedTitle(array $filter): string
    {
        $selected = $filter['selected'];

        return match ($filter['type']) {
            'bool' => __($filter['options'][$selected === '1' ? 0 : 1]),
            'date' => Carbon::createFromFormat('Y-m-d', $selected)->isoFormat('ll'),
            'duration' => __('Under :x', ['x' => implode(' ', FilterOptions::durationParts((int) $selected))]),
            'range', 'select' => __((string) $filter['options'][$selected]),
            default => $selected,
        };
    }

    /**
     * The letters of the alphabetical index keyed by their label.
     *
     * @return Collection
     */
    public function letteredIndex(): Collection
    {
        $keys = range('A', 'Z');
        $values = range('a', 'z');

        return collect($keys)
            ->combine($values)
            ->prepend('.', '#');
    }

    /**
     * Keeps the letter when it is one of the alphabetical index.
     *
     * @param string $letter
     *
     * @return void
     */
    protected function setLetter(string $letter): void
    {
        $letter = strtolower($letter);

        $this->letter = preg_match('/^[a-z.]$/', $letter) ? $letter : '';
    }

    /**
     * Resolves the search type the given slug names.
     *
     * @param string $type
     *
     * @return void
     */
    protected function setType(string $type): void
    {
        if ($type === '' || $type === 'all') {
            $type = $this->defaultType;
        }

        if ($type === '') {
            return;
        }

        $typeValue = collect($this->searchTypes)
            ->search(function ($value) use ($type) {
                return str($value)->slug()->value() === $type;
            });

        if ($typeValue === false || $typeValue === 'all') {
            return;
        }

        $this->type = $type;
        $this->typeValue = $typeValue;
    }

    /**
     * Keeps the page size when it is one of the offered sizes.
     *
     * @param int $perPage
     *
     * @return void
     */
    protected function setPerPage(int $perPage): void
    {
        $this->perPage = in_array($perPage, [25, 50, 100], true) ? $perPage : 25;
    }

    /**
     * The filters with the option that a parameter of their own names in the query string.
     *
     * @param array   $filters
     * @param Request $request
     *
     * @return array
     */
    protected static function withParameters(array $filters, Request $request): array
    {
        foreach ($filters as $key => $filter) {
            $slug = isset($filter['parameter']) ? $request->string($filter['parameter'])->value() : '';

            if ($slug === '') {
                continue;
            }

            $option = collect($filter['options'])->search(fn (string $option) => str($option)->slug()->value() === $slug);
            $filters[$key]['named'] = $option === false ? null : $option;
        }

        return $filters;
    }

    /**
     * Fills the selected value of each filter from the given input.
     *
     * @param array $filters
     * @param mixed $input
     *
     * @return void
     */
    protected function setFilter(array $filters, mixed $input): void
    {
        $input = is_array($input) ? $input : [];

        foreach ($filters as $key => $filter) {
            $filter['selected'] = $this->selectedFilterValue($filter, $input[$key] ?? $filter['named'] ?? null);
            $this->filter[$key] = $filter;
        }
    }

    /**
     * Fills the selected direction of the first order the given input names.
     *
     * @param array $orders
     * @param mixed $input
     *
     * @return void
     */
    protected function setOrder(array $orders, mixed $input): void
    {
        $input = is_array($input) ? $input : [];
        $isOrdering = false;

        foreach ($orders as $key => $order) {
            $direction = $input[$key] ?? null;
            $order['selected'] = !$isOrdering && in_array($direction, ['asc', 'desc'], true) ? $direction : null;
            $isOrdering = $isOrdering || $order['selected'] !== null;
            $this->order[$key] = $order;
        }
    }

    /**
     * The given input as a value the filter accepts.
     *
     * @param array $filter
     * @param mixed $value
     *
     * @return array|string|null
     */
    protected function selectedFilterValue(array $filter, mixed $value): array|string|null
    {
        if ($filter['type'] === 'multiselect') {
            return $this->selectedOptions($filter, $value);
        }

        if (!is_scalar($value) || $value === '') {
            return null;
        }

        $value = (string) $value;

        $accepted = match ($filter['type']) {
            'date' => Carbon::canBeCreatedFromFormat($value, 'Y-m-d'),
            'double' => is_numeric($value),
            'day' => preg_match('/^(0?[1-9]|[12]\d|3[01])$/', $value) === 1,
            'bool' => in_array($value, ['0', '1'], true),
            'rating' => collect(range(0.5, 5, 0.5))->contains(fn ($rating) => (string) $rating === $value),
            'duration' => collect($filter['options'] ?? [])->contains(fn ($seconds) => (string) $seconds === $value),
            'range', 'select' => collect($filter['options'] ?? [])->keys()->contains(fn ($option) => (string) $option === $value),
            default => strlen($value) <= 255,
        };

        return $accepted ? $value : null;
    }

    /**
     * The options the given input keeps and, when prefixed with a minus, leaves out.
     *
     * @param array $filter
     * @param mixed $value
     *
     * @return array|null
     */
    protected function selectedOptions(array $filter, mixed $value): ?array
    {
        $options = collect($filter['options'] ?? [])->keys()->map(fn ($option) => (string) $option);
        $values = collect(is_array($value) ? $value : [$value])
            ->filter(fn ($item) => is_scalar($item))
            ->map(fn ($item) => (string) $item)
            ->unique();

        $included = $values->intersect($options)->values();
        $excluded = $values->filter(fn (string $item) => str_starts_with($item, '-'))
            ->map(fn (string $item) => substr($item, 1))
            ->intersect($options)
            ->diff($included)
            ->values();

        if ($included->isEmpty() && $excluded->isEmpty()) {
            return null;
        }

        return ['include' => $included->all(), 'exclude' => $excluded->all()];
    }

    /**
     * The comparison a range like `2-12` or `101-` describes.
     *
     * @param string $range
     *
     * @return array
     */
    protected function rangeComparison(string $range): array
    {
        [$minimum, $maximum] = explode('-', $range);

        return $maximum === ''
            ? ['>=', (int) $minimum]
            : ['TO', [(int) $minimum, (int) $maximum]];
    }
}
