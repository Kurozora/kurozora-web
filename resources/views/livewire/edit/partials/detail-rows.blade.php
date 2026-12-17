@foreach ($this->detailKeys as $key)
    @if (array_key_exists($key, $this->options))
        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
            <x-edit.select id="edit-{{ $key }}" :value="$this->options[$key][$values[$key]] ?? __('None')" wire:model.live="values.{{ $key }}">
                @if (!$this->fields[$key]->isRequired($entry))
                    <option value="">{{ __('None') }}</option>
                @endif

                @foreach ($this->options[$key] as $optionValue => $optionName)
                    <option value="{{ $optionValue }}">{{ $optionName }}</option>
                @endforeach
            </x-edit.select>
        </x-edit.row>
    @elseif (in_array($key, $this->colorKeys, true))
        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
            <div class="flex items-center gap-2">
                <span class="w-20 text-right text-secondary uppercase">{{ $values[$key] }}</span>
                <input id="edit-{{ $key }}" type="color" class="shrink-0 w-8 h-8 p-0 bg-transparent border-0 rounded-md cursor-pointer" wire:model.change="values.{{ $key }}">
            </div>
        </x-edit.row>
    @elseif (in_array($key, $this->booleanKeys, true))
        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
            <input id="edit-{{ $key }}" type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model.live="values.{{ $key }}">
        </x-edit.row>
    @elseif (in_array($key, $this->dateKeys, true))
        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
            <x-edit.input id="edit-{{ $key }}" width="w-auto" type="date" wire:model.change="values.{{ $key }}" />
        </x-edit.row>
    @elseif (in_array($key, $this->numericKeys, true) || in_array($key, $this->decimalKeys, true))
        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
            <x-edit.input id="edit-{{ $key }}" width="w-1/2" type="number" min="0" :step="in_array($key, $this->decimalKeys, true) ? 'any' : '1'" :inputmode="in_array($key, $this->decimalKeys, true) ? 'decimal' : 'numeric'" placeholder="{{ $this->placeholders[$key] }}" wire:model.change="values.{{ $key }}" />
        </x-edit.row>
    @else
        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
            <x-edit.input id="edit-{{ $key }}" width="w-1/2" placeholder="{{ $this->placeholders[$key] }}" wire:model.blur="values.{{ $key }}" />
        </x-edit.row>
    @endif
@endforeach
