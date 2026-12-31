<?php

namespace App\Http\Requests;

use App\Enums\InCommonSection;
use App\Enums\RatingComparison;
use App\Enums\UserLibraryKind;
use App\Rules\ValidateBase64;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class GetInCommonRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'section' => ['bail', 'integer', new EnumValue(InCommonSection::class, false)],
            'kind' => ['bail', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'comparison' => ['bail', 'integer', new EnumValue(RatingComparison::class, false)],
            'query' => ['bail', 'nullable', 'string', 'max:255'],
            'filter' => ['bail', 'nullable', 'string', new ValidateBase64()],
            'sort' => ['bail', 'nullable', 'string', new ValidateBase64()],
            'limit' => ['bail', 'integer', 'min:1', 'max:100'],
            'page' => ['bail', 'integer', 'min:1'],
        ];
    }

    /**
     * Returns the search in the form the website sends it.
     *
     * @return Request
     */
    public function searchRequest(): Request
    {
        $kind = $this->validated('kind');
        $filters = collect($this->decoded('filter'))
            ->mapWithKeys(fn (mixed $value, int|string $key) => [str_replace('.', ':', $key) => $this->filterValue($value)])
            ->all();

        return new Request([
            'q' => $this->validated('query'),
            'type' => match ($kind === null ? null : (int) $kind) {
                UserLibraryKind::Anime => 'anime',
                UserLibraryKind::Manga => 'manga',
                UserLibraryKind::Novel => 'novels',
                UserLibraryKind::Game => 'games',
                UserLibraryKind::LiveAction => 'live-action',
                default => null,
            },
            'filter' => $filters,
            'order' => $this->decoded('sort'),
        ]);
    }

    /**
     * Returns the values an encoded parameter holds.
     *
     * @param string $parameter
     *
     * @return array
     */
    protected function decoded(string $parameter): array
    {
        $values = json_decode(base64_decode((string) $this->validated($parameter)), true);

        return is_array($values) ? $values : [];
    }

    /**
     * Returns the value of a filter in the form the website sends it.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    protected function filterValue(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $scalars = fn (string $key) => array_filter((array) ($value[$key] ?? []), is_scalar(...));

        return $scalars('from')[0] ?? [
            ...array_values($scalars('include')),
            ...array_map(fn (mixed $excluded) => '-' . $excluded, array_values($scalars('exclude'))),
        ];
    }
}
