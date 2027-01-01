@props([
    'label'       => null,
    'name'        => '',
    'placeholder' => '',
    'rows'        => 4,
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

    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->class(['ff-control', 'ff-control--textarea', 'ff-control--error' => (bool) $error]) }}
    >{{ $slot ?? '' }}</textarea>

    @if ($error)
        <span class="ff-field-error">{{ $error }}</span>
    @endif

</div>
