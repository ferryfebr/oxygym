@props([
    'name',
    'title',
    'action',
    'method' => 'DELETE',
    'label' => 'Hapus',
    'reasonLabel' => 'Alasan',
    'reasonRequired' => true,
])

@php
    $formId = 'confirm-' . $name;
@endphp

<x-modal :name="$name" :title="$title">
    <form id="{{ $formId }}" method="POST" action="{{ $action }}">
        @csrf
        @method($method)

        {{ $slot }}

        <div class="field" style="margin-top: var(--space-4);">
            <label class="field__label" for="{{ $formId }}-reason">
                {{ $reasonLabel }}@if ($reasonRequired)<span class="field__required" aria-hidden="true">*</span>@endif
            </label>
            <textarea id="{{ $formId }}-reason" name="reason" class="input" rows="3" required
                maxlength="255"></textarea>
        </div>
    </form>

    <x-slot:footer>
        <x-button variant="secondary" @click="$store.modals.close('{{ $name }}')">Batal</x-button>
        <x-button variant="danger" type="submit" form="{{ $formId }}">{{ $label }}</x-button>
    </x-slot:footer>
</x-modal>
