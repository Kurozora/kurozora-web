<?php

namespace App\Http\Resources;

use App\Livewire\Staff\Content\ExploreCategoryForm;
use App\Livewire\Staff\Content\KotodamaPuzzleForm;
use App\Livewire\Staff\RecordForm;
use App\Services\StaffContentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class StaffContentFormResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var RecordForm $resource
     */
    public $resource;

    /**
     * The kind of content the form edits.
     *
     * @var string $kind
     */
    private string $kind;

    /**
     * Create a new resource instance.
     *
     * @param RecordForm $resource
     * @param string     $kind
     *
     * @return void
     */
    public function __construct(RecordForm $resource, string $kind)
    {
        parent::__construct($resource);
        $this->kind = $kind;
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $form = $this->resource;
        $staffContentService = app(StaffContentService::class);
        $pickedSubjects = $staffContentService->pickedSubjects($form);
        $rules = $form->valueRules();
        $isRequired = fn (array $field, string $key) => ($field['isRequired'] ?? false) || in_array('required', is_array($rules[$key] ?? null) ? $rules[$key] : [], true);
        $options = fn (array $names) => collect($names)->map(fn (string $name, int|string $value) => ['value' => (string) $value, 'name' => $name])->values()->all();

        return [
            'id' => $form->recordID === null ? null : (string) $form->recordID,
            'type' => 'staff-content-forms',
            'attributes' => [
                'kind' => $this->kind,
                'sections' => collect($form->sections())->map(fn (array $section, string $sectionKey) => [
                    'key' => $sectionKey,
                    'name' => $section['name'],
                    'fields' => collect($section['fields'])->map(fn (array $field, string $key) => [
                        'key' => $key,
                        'name' => $field['name'],
                        'type' => $field['type'],
                        'help' => $field['help'] ?? null,
                        'placeholder' => $field['placeholder'] ?? null,
                        'emptyText' => $field['type'] === 'subject' ? ($field['emptyText'] ?? __('Nothing picked.')) : null,
                        'isRequired' => $isRequired($field, $key),
                        'isStacked' => (bool) ($field['isStacked'] ?? false),
                        'options' => array_key_exists('options', $field) ? $options($field['options']) : null,
                        'subjectKind' => $field['kind'] ?? null,
                        'subjectKindKey' => $field['kindKey'] ?? null,
                        'value' => $form->values[$key],
                        'subject' => $pickedSubjects[$key] ?? null,
                    ])->values()->all(),
                ])->values()->all(),
                'images' => $form->imageCollection() === null ? null : [
                    'name' => $form->imagesName(),
                    'isSingle' => $form->isSingleImage(),
                    'isRequired' => $form->isImageRequired(),
                    'items' => $form->images()->map(fn (Media $media) => [
                        'id' => $media->id,
                        'url' => $media->getFullUrl(),
                        'name' => $media->name,
                    ])->values()->all(),
                ],
                'items' => $form instanceof ExploreCategoryForm ? [
                    'kinds' => $options($form->itemKindNames()),
                    'kind' => $form->itemKind,
                    'canRemove' => $form->canRemoveItems(),
                    'rows' => $staffContentService->itemRows($form),
                ] : null,
                'canDelete' => $form->canDelete(),
                'canPickScheduledWord' => $form instanceof KotodamaPuzzleForm,
            ],
        ];
    }
}
