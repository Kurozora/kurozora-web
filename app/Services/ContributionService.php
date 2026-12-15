<?php

namespace App\Services;

use App\Enums\ChangeOperation;
use App\Enums\ChangeStatus;
use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ContributionService
{
    /**
     * Record a change to the entity that was made without going through the service.
     *
     * @param Model     $entity
     * @param array     $values The old and new value of each changed field.
     * @param User|null $author
     * @param int       $kind
     *
     * @return Contribution|null
     */
    public function recordApplied(Model $entity, array $values, ?User $author, int $kind = ContributionKind::Update): ?Contribution
    {
        $changes = [];

        foreach ($values as $key => [$oldValue, $newValue]) {
            $field = $entity::contributionField($key)
                ?? throw new InvalidArgumentException('No contribution field is registered for ' . $key . '.');

            if ($this->isSameValue($oldValue, $newValue)) {
                continue;
            }

            $changes[] = [
                'field' => $key,
                'operation' => ChangeOperation::Set,
                'old_value' => $this->encodeValue($oldValue),
                'new_value' => $this->encodeValue($newValue),
                'risk' => $field->riskFor($oldValue, $newValue),
            ];
        }

        if (empty($changes) && $kind === ContributionKind::Update) {
            return null;
        }

        return DB::transaction(function () use ($entity, $changes, $author, $kind) {
            $contribution = Contribution::create([
                'user_id' => $author?->id,
                'model_type' => $entity->getMorphClass(),
                'model_id' => $entity->getKey(),
                'kind' => $kind,
                'status' => ContributionStatus::Applied,
            ]);

            if (empty($changes)) {
                return $contribution;
            }

            $appliedAt = $contribution->created_at;

            ContributionChange::insert(array_map(fn (array $change) => $change + [
                'contribution_id' => $contribution->id,
                'model_type' => $contribution->model_type,
                'model_id' => $contribution->model_id,
                'status' => ChangeStatus::Applied,
                'applied_at' => $appliedAt,
                'created_at' => $appliedAt,
                'updated_at' => $appliedAt,
            ], $changes));

            return $contribution;
        });
    }

    /**
     * Whether two values of a field are the same.
     *
     * @param mixed $oldValue
     * @param mixed $newValue
     *
     * @return bool
     */
    private function isSameValue(mixed $oldValue, mixed $newValue): bool
    {
        if (is_numeric($oldValue) && is_numeric($newValue)) {
            return (string) $oldValue === (string) $newValue;
        }

        return $this->blankToNull($oldValue) === $this->blankToNull($newValue);
    }

    /**
     * The value, with an empty string or list counted as no value.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    private function blankToNull(mixed $value): mixed
    {
        return $value === '' || $value === [] ? null : $value;
    }

    /**
     * The value as stored in a JSON column.
     *
     * @param mixed $value
     *
     * @return string|null
     */
    private function encodeValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
