<?php

namespace App\Livewire\Staff\Content;

use App\Enums\StoreProductType;
use App\Livewire\Staff\RecordForm;
use App\Models\StoreProduct;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class StoreProductForm extends RecordForm
{
    /**
     * Prepare the component.
     *
     * @param StoreProduct|null $storeProduct
     *
     * @return void
     */
    public function mount(?StoreProduct $storeProduct = null): void
    {
        $this->mountRecord($storeProduct?->exists ? $storeProduct : null);
    }

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    public function sections(): array
    {
        return [
            'general' => [
                'name' => __('General'),
                'fields' => [
                    'product_id' => ['name' => __('Product ID'), 'type' => 'text', 'isStacked' => true, 'placeholder' => __('The store’s identifier of the product'), 'help' => __('The identifier the store sells the product under.')],
                    'name' => ['name' => __('Name'), 'type' => 'text', 'placeholder' => __('Name the product')],
                    'platform' => ['name' => __('Platform'), 'type' => 'text', 'placeholder' => __('Store platform'), 'help' => __('The store the product is sold on, like app-store.')],
                    'type' => ['name' => __('Type'), 'type' => 'select', 'isInteger' => true, 'isRequired' => true, 'default' => (string) StoreProductType::AutoRenewingSubscription, 'options' => collect(StoreProductType::getInstances())->mapWithKeys(fn (StoreProductType $type) => [(string) $type->value => $type->description])->all()],
                    'is_active' => ['name' => __('For Sale'), 'type' => 'toggle', 'default' => true, 'help' => __('Whether the product is sold and shown on the website’s store pages.')],
                ],
            ],
            'pricing' => [
                'name' => __('Pricing'),
                'fields' => [
                    'subscription_group' => ['name' => __('Subscription Group'), 'type' => 'text', 'placeholder' => __('Group identifier'), 'help' => __('Only for auto-renewing subscriptions.')],
                    'price_usd_milliunits' => ['name' => __('Price in USD Milliunits'), 'type' => 'number', 'placeholder' => __('Thousandths of a dollar'), 'help' => __('The base price in thousandths of a US dollar, so 3990 is $3.99.')],
                    'duration_days' => ['name' => __('Duration in Days'), 'type' => 'number', 'placeholder' => __('Days'), 'help' => __('How long a subscription lasts. Leave it empty for one-time purchases.')],
                    'entitlements' => ['name' => __('Entitlements'), 'type' => 'json', 'default' => '[]', 'placeholder' => __('A JSON list of entitlements'), 'help' => __('What the product unlocks, as a JSON list like ["plus"].')],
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
        return [
            'product_id' => ['required', 'string', 'max:255', Rule::unique(StoreProduct::class, 'product_id')->ignore($this->recordID)],
            'name' => ['required', 'string', 'max:255'],
            'platform' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_map('strval', StoreProductType::getValues()))],
            'is_active' => ['boolean'],
            'subscription_group' => ['nullable', 'string', 'max:255'],
            'price_usd_milliunits' => ['nullable', 'integer', 'min:0'],
            'duration_days' => ['nullable', 'integer', 'min:1'],
            'entitlements' => ['required', 'json', function (string $attribute, mixed $value, \Closure $fail) {
                $entitlements = json_decode((string) $value, true);

                if (!is_array($entitlements) || !array_is_list($entitlements) || collect($entitlements)->contains(fn (mixed $entitlement) => !is_string($entitlement))) {
                    $fail(__('Write the entitlements as a JSON list of names.'));
                }
            }],
        ];
    }

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    protected function modelClass(): string
    {
        return StoreProduct::class;
    }

    /**
     * The gate someone needs to use the form.
     *
     * @return string
     */
    protected function gate(): string
    {
        return 'manage-store';
    }

    /**
     * The address of the page listing the records.
     *
     * @return string
     */
    public function indexURL(): string
    {
        return route('staff.content.index', 'store-products');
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
        return route('staff.content.edit', ['store-products', $record->getKey()]);
    }
}
