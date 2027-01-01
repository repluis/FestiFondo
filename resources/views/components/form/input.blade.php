@props([
    'label'       => null,
    'name'        => '',
    'type'        => 'text',
    'placeholder' => '',
    'error'       => null,
    'required'    => false,
])

<div class="ff-field">

    @if ($label)
        <label for="{{ $name }}" class="ff-label">
            {{ $label }}
            @if ($required) <span class="ff-label-required">*</span> @endif
        </label>
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->class(['ff-control', 'ff-control--error' => (bool) $error]) }}
    >

    @if ($error)
        <span class="ff-field-error">{{ $error }}</span>
    @endif

</div>
