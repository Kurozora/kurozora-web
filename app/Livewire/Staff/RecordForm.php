<?php

namespace App\Livewire\Staff;

use App\Enums\StaffActionKind;
use App\Models\StaffAction;
use App\Support\StaffSubjectSearch;
use Carbon\Carbon;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

abstract class RecordForm extends Component
{
    use WithFileUploads;

    /**
     * The images picked to add.
     *
     * @var TemporaryUploadedFile[] $newImages
     */
    public array $newImages = [];

    /**
     * The images the file picker just returned.
     *
     * @var TemporaryUploadedFile|TemporaryUploadedFile[]|null $pickedImages
     */
    public mixed $pickedImages = null;

    /**
     * The IDs of the record's images in the order picked.
     *
     * @var int[] $imageOrder
     */
    public array $imageOrder = [];

    /**
     * The IDs of the images picked to remove.
     *
     * @var int[] $removedImageIDs
     */
    public array $removedImageIDs = [];

    /**
     * The search typed into each subject picker.
     *
     * @var array $subjectSearches
     */
    public array $subjectSearches = [];

    /**
     * The ID of the record edited, or null for a new one.
     *
     * @var int|null $recordID
     */
    #[Locked]
    public ?int $recordID = null;

    /**
     * The values of the fields.
     *
     * @var array $values
     */
    public array $values = [];

    /**
     * The values the fields started with.
     *
     * @var array $startingValues
     */
    #[Locked]
    public array $startingValues = [];

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    abstract protected function modelClass(): string;

    /**
     * The gate someone needs to use the form.
     *
     * @return string
     */
    abstract protected function gate(): string;

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    abstract public function sections(): array;

    /**
     * The validation rules of the values.
     *
     * @return array
     */
    abstract protected function valueRules(): array;

    /**
     * The address of the page listing the records.
     *
     * @return string
     */
    abstract public function indexURL(): string;

    /**
     * The address of a record's edit page.
     *
     * @param Model $record
     *
     * @return string
     */
    abstract protected function editURL(Model $record): string;

    /**
     * Prepare the form for the record, or for a new one.
     *
     * @param Model|null $record
     *
     * @return void
     */
    protected function mountRecord(?Model $record): void
    {
        abort_unless(auth()->user()?->can($this->gate()), 403);

        $this->recordID = $record?->getKey();
        $this->values = collect($this->fields())
            ->map(fn (array $field, string $key) => $record === null ? ($field['default'] ?? $this->emptyValue($field)) : $this->formValue($record, $key, $field))
            ->all();
        $this->startingValues = $this->values;
    }

    /**
     * Every field of the form keyed by attribute.
     *
     * @return array
     */
    #[Computed]
    public function fields(): array
    {
        return collect($this->sections())
            ->flatMap(fn (array $section) => $section['fields'])
            ->all();
    }

    /**
     * The keys of the fields whose value changed.
     *
     * @return array
     */
    #[Computed]
    public function changedKeys(): array
    {
        return array_keys(array_filter($this->values, fn (mixed $value, string $key) => $this->isChanged($key), ARRAY_FILTER_USE_BOTH));
    }

    /**
     * The number of changes in the form.
     *
     * @return int
     */
    #[Computed]
    public function changeCount(): int
    {
        return count($this->changedKeys) + count($this->newImages) + count($this->removedImageIDs) + ($this->isImageOrderChanged ? 1 : 0) + $this->extraChangeCount();
    }

    /**
     * The record edited, or null for a new one.
     *
     * @return Model|null
     */
    #[Computed]
    public function record(): ?Model
    {
        if ($this->recordID === null) {
            return null;
        }

        $modelClass = $this->modelClass();

        return $modelClass::withoutGlobalScopes()->findOrFail($this->recordID);
    }

    /**
     * Whether the person can delete the record.
     *
     * @return bool
     */
    #[Computed]
    public function canDelete(): bool
    {
        return $this->record !== null && (auth()->user()?->can('delete', $this->record) ?? false);
    }

    /**
     * The matches of each subject picker's search.
     *
     * @return array
     */
    #[Computed]
    public function subjectMatches(): array
    {
        return collect($this->fields())
            ->filter(fn (array $field) => $field['type'] === 'subject')
            ->map(function (array $field, string $key) {
                $kind = $this->subjectKind($key);

                return $kind === null ? [] : StaffSubjectSearch::matches($kind, (string) ($this->subjectSearches[$key] ?? ''));
            })
            ->all();
    }

    /**
     * The kind of subject a subject picker searches.
     *
     * @param string $key
     *
     * @return string|null
     */
    public function subjectKind(string $key): ?string
    {
        $field = $this->fields()[$key];

        if (array_key_exists('kind', $field)) {
            return $field['kind'];
        }

        $kind = $this->values[$field['kindKey']] ?? '';

        return array_key_exists($kind, $this->fields()[$field['kindKey']]['options']) ? $kind : null;
    }

    /**
     * The subject picked in each subject picker.
     *
     * @return array
     */
    #[Computed]
    public function pickedSubjects(): array
    {
        return collect($this->fields())
            ->filter(fn (array $field) => $field['type'] === 'subject')
            ->map(function (array $field, string $key) {
                $kind = $this->subjectKind($key);
                $subject = $kind !== null && $this->values[$key] !== ''
                    ? $kind::withoutGlobalScopes()->find((int) $this->values[$key])
                    : null;

                return $subject === null ? null : ['id' => $subject->getKey(), ...StaffSubjectSearch::row($subject)];
            })
            ->all();
    }

    /**
     * Pick a subject in a subject picker.
     *
     * @param string $key
     * @param int    $subjectID
     *
     * @return void
     */
    public function pickSubject(string $key, int $subjectID): void
    {
        if (($this->fields()[$key]['type'] ?? null) === 'subject') {
            $this->values[$key] = (string) $subjectID;
            $this->subjectSearches[$key] = '';
            unset($this->pickedSubjects, $this->subjectMatches);
        }
    }

    /**
     * Clear a subject picker.
     *
     * @param string $key
     *
     * @return void
     */
    public function clearSubject(string $key): void
    {
        if (($this->fields()[$key]['type'] ?? null) === 'subject') {
            $this->values[$key] = '';
            unset($this->pickedSubjects);
        }
    }

    /**
     * Clear the subject when its kind changes.
     *
     * @param mixed  $value
     * @param string $key
     *
     * @return void
     */
    public function updatedValues(mixed $value, string $key): void
    {
        foreach ($this->fields() as $fieldKey => $field) {
            if ($field['type'] === 'subject' && ($field['kindKey'] ?? null) === $key) {
                $this->values[$fieldKey] = '';
                $this->subjectSearches[$fieldKey] = '';
            }
        }
    }

    /**
     * The record's images that stay.
     *
     * @return Collection
     */
    #[Computed]
    public function images(): Collection
    {
        if ($this->record === null || $this->imageCollection() === null) {
            return collect();
        }

        $images = $this->record->getMedia($this->imageCollection())
            ->reject(fn (Media $media) => in_array($media->id, $this->removedImageIDs, true));

        if (empty($this->imageOrder)) {
            return $images->values();
        }

        return $images
            ->sortBy(fn (Media $media) => array_search($media->id, $this->imageOrder, true))
            ->values();
    }

    /**
     * Move one of the record's images to a new position.
     *
     * @param string $key
     * @param int    $position
     *
     * @return void
     */
    public function sortImages(string $key, int $position): void
    {
        $order = $this->images->pluck('id')->map(fn (mixed $id) => (int) $id)->all();
        $index = array_search((int) $key, $order, true);

        if ($index === false) {
            return;
        }

        array_splice($order, $index, 1);
        array_splice($order, max(0, min($position, count($order))), 0, [(int) $key]);
        $this->imageOrder = $order;
        unset($this->images, $this->changeCount);
    }

    /**
     * Whether the record's images were put in a new order.
     *
     * @return bool
     */
    #[Computed]
    public function isImageOrderChanged(): bool
    {
        if (empty($this->imageOrder) || $this->record === null || $this->imageCollection() === null) {
            return false;
        }

        $savedOrder = $this->record->getMedia($this->imageCollection())
            ->reject(fn (Media $media) => in_array($media->id, $this->removedImageIDs, true))
            ->pluck('id')
            ->map(fn (mixed $id) => (int) $id)
            ->values()
            ->all();

        return $savedOrder !== $this->images->pluck('id')->map(fn (mixed $id) => (int) $id)->all();
    }

    /**
     * Whether more images can be added.
     *
     * @return bool
     */
    #[Computed]
    public function canAddImages(): bool
    {
        return !$this->isSingleImage() || ($this->images->count() + count($this->newImages)) === 0;
    }

    /**
     * Remove one of the record's images when the form is saved.
     *
     * @param int $mediaID
     *
     * @return void
     */
    public function removeImage(int $mediaID): void
    {
        if (!in_array($mediaID, $this->removedImageIDs, true)) {
            $this->removedImageIDs[] = $mediaID;
        }

        unset($this->images, $this->canAddImages);
    }

    /**
     * Add the images the file picker returned to the images to add.
     *
     * @return void
     */
    public function updatedPickedImages(): void
    {
        $pickedImages = is_array($this->pickedImages) ? $this->pickedImages : [$this->pickedImages];
        $this->newImages = [...$this->newImages, ...array_filter($pickedImages, fn (mixed $file) => $file instanceof TemporaryUploadedFile)];
        $this->pickedImages = null;
        $this->resetErrorBag('newImages');
        unset($this->canAddImages);
    }

    /**
     * Drop an image picked to add.
     *
     * @param int $index
     *
     * @return void
     */
    public function removeNewImage(int $index): void
    {
        unset($this->newImages[$index]);
        $this->newImages = array_values($this->newImages);
        $this->resetErrorBag('newImages');
        unset($this->canAddImages);
    }

    /**
     * Put a field back to the value it started with.
     *
     * @param string $key
     *
     * @return void
     */
    public function undo(string $key): void
    {
        if (array_key_exists($key, $this->startingValues)) {
            $this->values[$key] = $this->startingValues[$key];
            $this->resetErrorBag('values.' . $key);
        }
    }

    /**
     * Put every field back to the value it started with.
     *
     * @return void
     */
    public function discard(): void
    {
        $this->values = $this->startingValues;
        $this->newImages = [];
        $this->removedImageIDs = [];
        $this->imageOrder = [];
        $this->resetErrorBag();
        unset($this->images, $this->canAddImages);
    }

    /**
     * Save the record and record what changed.
     *
     * @return void
     */
    public function save(): void
    {
        abort_unless(auth()->user()?->can($this->gate()), 403);

        $this->resetErrorBag();
        $this->validate([
            ...collect($this->valueRules())->mapWithKeys(fn (mixed $rules, string $key) => ['values.' . $key => $rules])->all(),
            'newImages' => ['array', 'max:' . ($this->isSingleImage() ? 1 : 20)],
            'newImages.*' => $this->imageRules(),
        ], [], [
            ...collect($this->fields())->mapWithKeys(fn (array $field, string $key) => ['values.' . $key => mb_strtolower($field['name'])])->all(),
            'newImages.*' => __('image'),
        ]);

        if ($this->imageCollection() !== null && $this->isImageRequired() && ($this->images->count() + count($this->newImages)) === 0) {
            $this->addError('newImages', __('Add an image.'));
            return;
        }

        $record = $this->record;
        $isNew = $record === null;
        $changedKeys = $isNew ? array_keys($this->fields()) : $this->changedKeys;

        if (!$isNew && $this->changeCount === 0) {
            return;
        }

        $modelClass = $this->modelClass();
        $record ??= new $modelClass;
        $attributes = collect($changedKeys)
            ->mapWithKeys(fn (string $key) => [$key => $this->attributeValue($key, $this->fields()[$key])])
            ->all();

        DB::transaction(function () use ($record, $attributes, $isNew, $changedKeys) {
            $record->forceFill($this->prepareAttributes($attributes, $record))->save();
            $extraChanges = [...$this->saveImages($record), ...$this->saveExtras($record)];
            $changes = collect($changedKeys)
                ->mapWithKeys(fn (string $key) => [$key => $isNew ? ['new' => $this->values[$key]] : ['old' => $this->startingValues[$key], 'new' => $this->values[$key]]])
                ->merge($extraChanges)
                ->all();

            StaffAction::record($isNew ? StaffActionKind::CreateContent : StaffActionKind::UpdateContent, $record, auth()->user(), ['changes' => $changes]);
        });

        session()->flash('success', $isNew ? __('Added.') : __('Saved.'));
        $this->redirect($this->editURL($record), navigate: true);
    }

    /**
     * Delete the record.
     *
     * @return void
     */
    public function delete(): void
    {
        abort_unless($this->canDelete, 403);

        $record = $this->record;

        DB::transaction(function () use ($record) {
            StaffAction::record(StaffActionKind::DeleteContent, $record, auth()->user(), ['values' => $this->startingValues]);
            $record->delete();
        });

        session()->flash('success', __('Deleted.'));
        $this->redirect($this->indexURL(), navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.record-form', [
            'extrasView' => $this->extrasView(),
            'hasImages' => $this->imageCollection() !== null,
            'isSingleImage' => $this->isSingleImage(),
        ]);
    }

    /**
     * The view of the parts of the form beyond its fields.
     *
     * @return string|null
     */
    protected function extrasView(): ?string
    {
        return null;
    }

    /**
     * The number of changes to the parts of the form beyond its fields.
     *
     * @return int
     */
    protected function extraChangeCount(): int
    {
        return 0;
    }

    /**
     * The media collection of the record's images.
     *
     * @return string|null
     */
    protected function imageCollection(): ?string
    {
        return null;
    }

    /**
     * Whether the record has one image at most.
     *
     * @return bool
     */
    protected function isSingleImage(): bool
    {
        return false;
    }

    /**
     * Whether the record needs an image.
     *
     * @return bool
     */
    protected function isImageRequired(): bool
    {
        return false;
    }

    /**
     * The validation rules of each image added.
     *
     * @return array
     */
    protected function imageRules(): array
    {
        return ['image', 'max:2048'];
    }

    /**
     * The name of the record's images.
     *
     * @return string
     */
    public function imagesName(): string
    {
        return __('Images');
    }

    /**
     * Remove and add the images picked.
     *
     * @param Model $record
     *
     * @return array The changes to record.
     */
    private function saveImages(Model $record): array
    {
        $collection = $this->imageCollection();
        $isReordered = $this->isImageOrderChanged;

        if ($collection === null || (empty($this->removedImageIDs) && empty($this->newImages) && !$isReordered)) {
            return [];
        }

        $keptOrder = $this->images->pluck('id')->map(fn (mixed $id) => (int) $id)->all();
        $removedImages = $record->media()
            ->where('collection_name', '=', $collection)
            ->whereKey($this->removedImageIDs)
            ->get();
        $removedImages->each(fn (Media $media) => $media->delete());
        $addedImages = collect($this->newImages)
            ->map(fn (TemporaryUploadedFile $upload) => $record->addMedia($upload->getRealPath())
                ->usingName((string) ($record->getAttribute('name') ?? $upload->getClientOriginalName()))
                ->usingFileName($upload->getClientOriginalName())
                ->toMediaCollection($collection));

        if ($isReordered) {
            Media::setNewOrder([...$keptOrder, ...$addedImages->pluck('id')->all()]);
        }

        return [
            'images' => [
                'removed' => $removedImages->pluck('file_name')->all(),
                'added' => $addedImages->pluck('file_name')->all(),
                'reordered' => $isReordered,
            ],
        ];
    }

    /**
     * Save the parts of the form beyond its fields.
     *
     * @param Model $record
     *
     * @return array The changes to record.
     */
    protected function saveExtras(Model $record): array
    {
        return [];
    }

    /**
     * Adjust the attributes before they're saved.
     *
     * @param array $attributes
     * @param Model $record
     *
     * @return array
     */
    protected function prepareAttributes(array $attributes, Model $record): array
    {
        return $attributes;
    }

    /**
     * Whether a field's value changed.
     *
     * @param string $key
     *
     * @return bool
     */
    protected function isChanged(string $key): bool
    {
        return array_key_exists($key, $this->startingValues) && $this->values[$key] !== $this->startingValues[$key];
    }

    /**
     * The value a field shows for the record.
     *
     * @param Model  $record
     * @param string $key
     * @param array  $field
     *
     * @return mixed
     */
    protected function formValue(Model $record, string $key, array $field): mixed
    {
        $value = $record->getAttributes()[$key] ?? null;

        return match ($field['type']) {
            'toggle' => (bool) $value,
            'date' => $value === null ? '' : Carbon::parse($value)->format('Y-m-d'),
            'datetime' => $value === null ? '' : Carbon::parse($value)->format('Y-m-d\TH:i'),
            'json' => $value === null ? '' : json_encode(json_decode($value, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            default => $value === null ? '' : (string) $value,
        };
    }

    /**
     * The attribute a field's value is saved as.
     *
     * @param string $key
     * @param array  $field
     *
     * @return mixed
     */
    protected function attributeValue(string $key, array $field): mixed
    {
        $value = $this->values[$key];

        if ($field['type'] === 'toggle') {
            return (bool) $value;
        }

        $value = is_string($value) ? trim($value) : $value;

        if ($value === '' || $value === null) {
            return null;
        }

        return match ($field['type']) {
            'number', 'subject' => (int) $value,
            'select' => ($field['isInteger'] ?? false) ? (int) $value : $value,
            'date' => Carbon::parse($value)->startOfDay(),
            'datetime' => Carbon::parse($value),
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    /**
     * The value an empty field starts with.
     *
     * @param array $field
     *
     * @return mixed
     */
    private function emptyValue(array $field): mixed
    {
        return $field['type'] === 'toggle' ? false : '';
    }
}
