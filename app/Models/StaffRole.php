<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Support\ContributionField;
use App\Support\LookupContributionFields;
use App\Traits\Model\Contributable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StaffRole extends KModel
{
    use Contributable,
        HasFactory;

    // Table name
    const string TABLE_NAME = 'staff_roles';
    protected $table = self::TABLE_NAME;

    /**
     * The fields staff can edit.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        return [
            ContributionField::column('description', __('Description'), ContributionRisk::Low)
                ->help(__('What someone in the role does.'))
                ->rules(['required', 'string', 'max:255']),
            LookupContributionFields::uniqueName(self::TABLE_NAME, false)
                ->help(__('The role as credits name it, like Director or Original Creator.')),
        ];
    }

    /**
     * The gate someone needs to edit staff roles.
     *
     * @return string|null
     */
    public static function contributionEditGate(): ?string
    {
        return 'edit-catalog';
    }
}
