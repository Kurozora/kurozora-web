@foreach ($this::IMAGE_COLLECTIONS as $collection)
    <div wire:key="image-list-{{ $collection }}">
        <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->fields['media.' . $collection]->name }}</h2>

        <x-edit.image-list
            :collection="$collection"
            :images="$this->currentImages[$collection]"
            :uploads="array_map(fn ($upload) => $upload->temporaryUrl(), $imageUploads[$collection] ?? [])"
            :removals="$imageRemovals[$collection] ?? []"
            :is-single="$this->fields['media.' . $collection]->isSingleImage()"
            :editing-uuid="($editingImage['collection'] ?? null) === $collection ? $editingImage['uuid'] : null"
            :is-changed="in_array('media.' . $collection, $this->changedKeys, true) || in_array('media.' . $collection . '_order', $this->changedKeys, true)"
            :needs-review="in_array('media.' . $collection, $this->waitingKeys, true)"
        />
    </div>
@endforeach

<x-edit.image-details
    :image="$this->currentImages[$editingImage['collection'] ?? ''][$editingImage['uuid'] ?? ''] ?? null"
    :collection="$editingImage['collection'] ?? null"
    :draft="$imageDraft"
/>
