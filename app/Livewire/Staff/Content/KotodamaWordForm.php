<?php

namespace App\Livewire\Staff\Content;

use App\Enums\Minigames\Kotodama\Difficulty;
use App\Livewire\Staff\RecordForm;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Minigames\Kotodama\Word;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use App\Support\StaffSubjectSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class KotodamaWordForm extends RecordForm
{
    /**
     * The kinds of subjects a word's hints can come from.
     *
     * @var string[]
     */
    const array SUBJECT_KINDS = [Anime::class, Manga::class, Game::class, Song::class, Character::class, Person::class, Studio::class];

    /**
     * Prepare the component.
     *
     * @param Word|null $word
     *
     * @return void
     */
    public function mount(?Word $word = null): void
    {
        $this->mountRecord($word?->exists ? $word : null);
    }

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    public function sections(): array
    {
        return [
            'word' => [
                'name' => __('Word'),
                'fields' => [
                    'answer' => ['name' => __('Answer'), 'type' => 'text', 'placeholder' => __('Five lowercase letters'), 'help' => __('Only the letters a to z, :x of them.', ['x' => Word::LENGTH])],
                    'difficulty' => ['name' => __('Difficulty'), 'type' => 'select', 'isInteger' => true, 'isRequired' => true, 'default' => (string) Difficulty::Normal, 'options' => collect(Difficulty::getInstances())->mapWithKeys(fn (Difficulty $difficulty) => [(string) $difficulty->value => $difficulty->description])->all()],
                ],
            ],
            'hints' => [
                'name' => __('Hints'),
                'fields' => [
                    'hint_text' => ['name' => __('Hint'), 'type' => 'textarea', 'placeholder' => __('A nudge toward the answer'), 'help' => __('Shown once the player has made 3 wrong guesses.')],
                    'subject_type' => ['name' => __('Subject Kind'), 'type' => 'select', 'options' => collect(self::SUBJECT_KINDS)->mapWithKeys(fn (string $kind) => [$kind => StaffSubjectSearch::kindName($kind)])->all()],
                    'subject_id' => ['name' => __('Subject'), 'type' => 'subject', 'kindKey' => 'subject_type', 'placeholder' => __('Search for the subject'), 'emptyText' => __('No subject picked.'), 'help' => __('The entry the generated hints and picture come from.')],
                ],
            ],
            'availability' => [
                'name' => __('Availability'),
                'fields' => [
                    'is_active' => ['name' => __('Active'), 'type' => 'toggle', 'default' => true],
                    'is_nsfw' => ['name' => __('NSFW'), 'type' => 'toggle'],
                    'released_at' => ['name' => __('Released'), 'type' => 'datetime', 'help' => __('In UTC. The word can only be scheduled after this.')],
                ],
            ],
        ];
    }

    /**
     * The validation rules of the values.
     *
     * @return array
     */
    protected function valueRules(): array
    {
        $kind = in_array($this->values['subject_type'] ?? null, self::SUBJECT_KINDS, true) ? $this->values['subject_type'] : null;

        return [
            'answer' => ['required', 'string', 'size:' . Word::LENGTH, 'regex:/^[a-z]+$/', Rule::unique(Word::class, 'answer')->ignore($this->recordID)],
            'difficulty' => ['required', Rule::in(array_map('strval', Difficulty::getValues()))],
            'hint_text' => ['nullable', 'string', 'max:500'],
            'subject_type' => ['nullable', Rule::in(self::SUBJECT_KINDS)],
            'subject_id' => [Rule::requiredIf($kind !== null), 'nullable', 'integer', ...($kind === null ? [] : [Rule::exists((new $kind)->getTable(), 'id')])],
            'is_active' => ['boolean'],
            'is_nsfw' => ['boolean'],
            'released_at' => ['nullable', 'date'],
        ];
    }

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    protected function modelClass(): string
    {
        return Word::class;
    }

    /**
     * The gate someone needs to use the form.
     *
     * @return string
     */
    protected function gate(): string
    {
        return 'administer';
    }

    /**
     * The address of the page listing the records.
     *
     * @return string
     */
    public function indexURL(): string
    {
        return route('staff.content.index', 'kotodama-words');
    }

    /**
     * The address of a record's edit page.
     *
     * @param Model $record
     *
     * @return string
     */
    protected function editURL(Model $record): string
    {
        return route('staff.content.edit', ['kotodama-words', $record->getKey()]);
    }
}
