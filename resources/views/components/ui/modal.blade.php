@props([
    'id'    => 'modal',
    'title' => '',
    'size'  => 'md',  {{-- sm | md | lg | xl --}}
])

@php
    $allowedSizes = ['sm', 'md', 'lg', 'xl'];
    $dialogSize   = in_array($size, $allowedSizes, true) ? $size : 'md';
@endphp

{{-- Overlay --}}
<div id="{{ $id }}"
     class="ff-modal-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $id }}-title"
     onclick="if(event.target===this) closeModal('{{ $id }}')">

    {{-- Dialog --}}
    <div class="ff-modal-dialog ff-modal-dialog--{{ $dialogSize }}">
        {{-- Header --}}
        <div class="ff-modal-header">
            <h3 id="{{ $id }}-title" class="ff-modal-title">{{ $title }}</h3>
            <button type="button"
                    class="ff-modal-close"
                    aria-label="Cerrar"
                    onclick="closeModal('{{ $id }}')">
                &times;
            </button>
        </div>

        {{-- Body --}}
        <div class="ff-modal-body">
            {{ $slot }}
        </div>

        {{-- Footer --}}
        @isset($footer)
            <div class="ff-modal-footer">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>

@once
<script>
function openModal(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = 'flex';
}
function closeModal(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = 'none';
}
</script>
@endonce
