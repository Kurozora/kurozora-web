<?php

namespace App\Livewire\Staff\Content;

use App\Livewire\Staff\RecordForm;
use App\Models\Minigames\Kotodama\DailyPuzzle;
use App\Models\Minigames\Kotodama\Word;
use App\Services\Minigames\Kotodama\PuzzleResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use RuntimeException;

class KotodamaPuzzleForm extends RecordForm
{
    /**
     * Prepare the component.
     *
     * @param DailyPuzzle|null $dailyPuzzle
     *
     * @return void
     */
    public function mount(?DailyPuzzle $dailyPuzzle = null): void
    {
        $this->mountRecord($dailyPuzzle?->exists ? $dailyPuzzle : null);
    }

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    public function sections(): array
    {
        return [
            'puzzle' => [
                'name' => __('Puzzle'),
                'fields' => [
                    'puzzle_date' => ['name' => __('Date'), 'type' => 'date'],
                    'puzzle_number' => ['name' => __('Number'), 'type' => 'number', 'placeholder' => __('Puzzle number'), 'help' => $this->recordID === null ? __('Leave it empty to use the next number.') : null],
                    'word_id' => ['name' => __('Word'), 'type' => 'subject', 'kind' => Word::class, 'placeholder' => __('Search by answer'), 'emptyText' => __('No word picked.')],
                ],
            ],
        ];
    }

    /**
     * Pick the word the daily schedule would pick next.
     *
     * @return void
     */
    public function pickScheduledWord(): void
    {
        abort_unless(auth()->user()?->can($this->gate()), 403);

        try {
            $this->pickSubject('word_id', PuzzleResolver::pickNextWord()->id);
        } catch (RuntimeException $exception) {
            $this->addError('values.word_id', $exception->getMessage());
        }
    }

    /**
     * The validation rules of the values.
     *
     * @return array
     */
    protected function valueRules(): array
    {
        return [
            'puzzle_date' => ['required', 'date_format:Y-m-d', Rule::unique(DailyPuzzle::class, 'puzzle_date')->ignore($this->recordID)],
            'puzzle_number' => [$this->recordID === null ? 'nullable' : 'required', 'integer', 'min:1', Rule::unique(DailyPuzzle::class, 'puzzle_number')->ignore($this->recordID)],
            'word_id' => ['required', 'integer', Rule::exists(Word::class, 'id')],
        ];
    }

    /**
     * Number a new puzzle after the last one when no number is given.
     *
     * @param array $attributes
     * @param Model $record
     *
     * @return array
     */
    protected function prepareAttributes(array $attributes, Model $record): array
    {
        if (!$record->exists && ($attributes['puzzle_number'] ?? null) === null) {
            $attributes['puzzle_number'] = (int) DailyPuzzle::max('puzzle_number') + 1;
        }

        return $attributes;
    }

    /**
     * The view of the parts of the form beyond its fields.
     *
     * @return string|null
     */
    protected function extrasView(): ?string
    {
        return 'livewire.staff.content.kotodama-puzzle-extras';
    }

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    protected function modelClass(): string
    {
        return DailyPuzzle::class;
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
        return route('staff.content.index', 'kotodama-puzzles');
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
        return route('staff.content.edit', ['kotodama-puzzles', $record->getKey()]);
    }
}
