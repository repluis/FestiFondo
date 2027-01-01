@props([
    'label'   => '',
    'name'    => '',
    'checked' => false,
    'error'   => null,
])

<div class="ff-field">

    <label class="ff-check">
        <input
            type="checkbox"
            id="{{ $name }}"
            name="{{ $name }}"
            {{ $checked ? 'checked' : '' }}
            {{ $attributes->class(['ff-check-input']) }}
        >
        <span>{{ $label }}</span>
    </label>

    @if ($error)
        <span class="ff-field-error">{{ $error }}</span>
    @endif

</div>
