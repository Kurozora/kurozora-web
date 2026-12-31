<?php

namespace App\Livewire\Staff\Content;

use App\Livewire\Staff\RecordForm;
use App\Models\Anime;
use App\Models\Editorial;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Support\StaffSubjectSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class EditorialForm extends RecordForm
{
    /**
     * The kinds of titles an editorial can be about.
     *
     * @var string[]
     */
    const array SUBJECT_KINDS = [Anime::class, Manga::class, Game::class, LiveAction::class];

    /**
     * Prepare the component.
     *
     * @param Editorial|null $editorial
     *
     * @return void
     */
    public function mount(?Editorial $editorial = null): void
    {
        $this->mountRecord($editorial?->exists ? $editorial : null);
    }

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    public function sections(): array
    {
        return [
            'title' => [
                'name' => __('Title'),
                'fields' => [
                    'model_type' => ['name' => __('Kind'), 'type' => 'select', 'isRequired' => true, 'default' => Anime::class, 'options' => collect(self::SUBJECT_KINDS)->mapWithKeys(fn (string $kind) => [$kind => StaffSubjectSearch::kindName($kind)])->all()],
                    'model_id' => ['name' => __('Title'), 'type' => 'subject', 'kindKey' => 'model_type', 'placeholder' => __('Search for the title'), 'emptyText' => __('No title picked.')],
                ],
            ],
            'editorial' => [
                'name' => __('Editorial'),
                'fields' => [
                    'body' => ['name' => __('Body'), 'type' => 'textarea', 'placeholder' => __('Why this title is worth someone’s time')],
                    'byline' => ['name' => __('Byline'), 'type' => 'text', 'placeholder' => __('Who wrote it'), 'help' => __('Shown in place of an author. Leave it empty to credit the app itself.')],
                    'published_at' => ['name' => __('Published'), 'type' => 'datetime', 'help' => __('In UTC. Leave it empty to keep the editorial a draft.')],
                ],
            ],
        ];
    }

    /**
     * The validation rules of the values.
     *
     * @return array
     */
    public function valueRules(): array
    {
        $kind = in_array($this->values['model_type'] ?? null, self::SUBJECT_KINDS, true) ? $this->values['model_type'] : null;

        return [
            'model_type' => ['required', Rule::in(self::SUBJECT_KINDS)],
            'model_id' => ['required', 'integer', ...($kind === null ? [] : [Rule::exists((new $kind)->getTable(), 'id')])],
            'body' => ['required', 'string', 'max:65535'],
            'byline' => ['nullable', 'string', 'max:255'],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    public function modelClass(): string
    {
        return Editorial::class;
    }

    /**
     * The gate someone needs to use the form.
     *
     * @return string
     */
    public function gate(): string
    {
        return 'edit-catalog';
    }

    /**
     * The address of the page listing the records.
     *
     * @return string
     */
    public function indexURL(): string
    {
        return route('staff.content.index', 'editorials');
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
        return route('staff.content.edit', ['editorials', $record->getKey()]);
    }
}
