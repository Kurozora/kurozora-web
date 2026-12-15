<?php

namespace App\Http\Resources;

use App\Enums\Importer;
use App\Enums\LockScope;
use App\Models\FieldLock;
use App\Support\ContributionFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FieldLockResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var FieldLock $resource
     */
    public $resource;

    /**
     * The formatter for the fields of the locked entity.
     *
     * @var ContributionFormatter $formatter
     */
    private ContributionFormatter $formatter;

    /**
     * Create a new resource instance.
     *
     * @param FieldLock             $resource
     * @param ContributionFormatter $formatter
     */
    public function __construct(FieldLock $resource, ContributionFormatter $formatter)
    {
        parent::__construct($resource);

        $this->formatter = $formatter;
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
        $resource = FieldLockResourceIdentity::make($this->resource)->toArray($request);
        $lock = $this->resource;
        $upstreamValues = [];

        foreach ($lock->upstream_values ?? [] as $importerKey => $values) {
            foreach ($values as $key => $value) {
                $upstreamValues[] = [
                    'importer' => Importer::getDescription(Importer::getValue($importerKey)),
                    'field' => $key,
                    'name' => $this->formatter->fieldLabel($key),
                    'value' => $this->formatter->fieldValue($key, $value),
                ];
            }
        }

        $lockedBy = $lock->lockedBy ?? $lock->contributionChange?->contribution?->user;

        return array_merge($resource, [
            'attributes' => [
                'field' => $lock->field,
                'name' => $this->formatter->fieldLabel($lock->field),
                'blocksImporters' => $lock->blocks->hasFlag(LockScope::Importers),
                'blocksContributors' => $lock->blocks->hasFlag(LockScope::Contributors),
                'reason' => $lock->reason,
                'isAutomatic' => $lock->locked_by === null,
                'upstreamValues' => $upstreamValues,
                'createdAt' => $lock->created_at?->timestamp,
                'releasedAt' => $lock->released_at?->timestamp,
            ],
            'relationships' => [
                'users' => [
                    'data' => $lockedBy === null ? [] : UserResourceBasic::collection([$lockedBy]),
                ],
            ],
        ]);
    }
}
