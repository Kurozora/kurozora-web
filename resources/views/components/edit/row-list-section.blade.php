@props(['key'])

@php
    /** @var \App\Livewire\Anime\EditForm $form */
    $form = $__livewire;
@endphp

<div>
    <h2 class="mb-3 pl-1 text-lg font-bold">{{ $form->fields[$key]->name }}</h2>

    <x-edit.row-list
        :key="$key"
        :help="$form->fields[$key]->helpText()"
        :inputs="$form->rowInputs[$key]"
        :add-draft="$form->rowDrafts[$key]['add'] ?? []"
        :add-labels="$form->rowDraftLabels[$key]['add'] ?? []"
        :add-matches="$form->rowMatches($key, 'add')"
        :editing-identity="$form->editingRows[$key] ?? null"
        :edit-draft="$form->rowDrafts[$key]['edit'] ?? []"
        :edit-labels="$form->rowDraftLabels[$key]['edit'] ?? []"
        :edit-matches="$form->rowMatches($key, 'edit')"
        :page="$form->rowPage($key)"
        :is-changed="in_array($key, $form->changedKeys, true)"
        :needs-review="in_array($key, $form->waitingKeys, true)"
    />
</div>
