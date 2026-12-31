<?php

namespace App\Http\Requests;

use App\Enums\ShareCardKind;
use App\Enums\ShareCardStyle;
use App\Support\LibraryCard;
use App\Support\ShareCardContent;
use BenSampo\Enum\Rules\EnumValue;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShareCardRequest extends FormRequest
{
    /**
     * The number of lyric lines a card holds.
     *
     * @var int
     */
    const int MAXIMUM_LINES = 6;

    /**
     * The longest description of a library card.
     *
     * @var int
     */
    const int MAXIMUM_LIBRARY_LENGTH = 2500;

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
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        $item = (string) ($this->route('item') ?? $this->string('item'));
        [$kind, $key] = array_pad(explode('.', $item, 2), 2, '');

        $this->merge([
            'item' => $item,
            'kind' => ctype_digit($kind) ? (int) $kind : null,
            'key' => $key,
            'lines' => self::splitLineKeys($this->input('lines')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'item' => ['required', 'string', 'max:255'],
            'kind' => ['required', new EnumValue(ShareCardKind::class)],
            'key' => ['required', 'string', 'max:255'],
            'lines' => ['array', 'list', 'max:' . self::MAXIMUM_LINES],
            'lines.*' => ['string', 'distinct', 'max:16'],
            'style' => [new EnumValue(ShareCardStyle::class, false)],
            'status' => ['integer', 'min:0'],
            'rating' => ['numeric', 'min:0.5', 'max:5', 'multiple_of:0.5'],
            'library' => ['bail', 'nullable', Rule::requiredIf($this->input('kind') === ShareCardKind::Library), 'string', 'max:' . self::MAXIMUM_LIBRARY_LENGTH, function (string $attribute, mixed $value, Closure $fail) {
                if (LibraryCard::parse($value) === null) {
                    $fail(__('validation.exists', ['attribute' => $attribute]));
                }
            }],
        ];
    }

    /**
     * The content of the card.
     *
     * @return ShareCardContent
     */
    public function content(): ShareCardContent
    {
        $model = $this->sharedModel();

        if ($this->validated('kind') !== ShareCardKind::Library) {
            return new ShareCardContent($model, $this->lineKeys());
        }

        ['kind' => $kind, 'choice' => $choice] = LibraryCard::parse($this->validated('library'));

        return new ShareCardContent($model, library: LibraryCard::make($model, $kind, $choice));
    }

    /**
     * The page on the card.
     *
     * @return Model
     */
    public function sharedModel(): Model
    {
        return ShareCardKind::fromValue($this->validated('kind'))->find($this->validated('key'));
    }

    /**
     * The keys of the picked lyric lines.
     *
     * @return string[]
     */
    public function lineKeys(): array
    {
        return $this->validated('kind') === ShareCardKind::Song ? $this->validated('lines', []) : [];
    }

    /**
     * Splits the lyric lines of a link into their keys.
     *
     * @param mixed $lines
     *
     * @return string[]
     */
    public static function splitLineKeys(mixed $lines): array
    {
        return is_string($lines) && $lines !== '' ? explode('.', $lines) : [];
    }
}
