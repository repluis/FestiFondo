@props([
    'label'    => null,
    'name'     => '',
    'options'  => [],   {{-- ['value' => 'Label', ...] --}}
    'selected' => null,
    'error'    => null,
    'required' => false,
])

<div class="ff-field">

    @if ($label)
        <label for="{{ $name }}" class="ff-label">
            {{ $label }}
            @if ($required) <span class="ff-label-required">*</span> @endif
        </label>
    @endif

    <select
        id="{{ $name }}"
        name="{{ $name }}"
        {{ $attributes->class(['ff-control', 'ff-control--select', 'ff-control--error' => (bool) $error]) }}
    >
        <option value="">-- Select --</option>
        @foreach ($options as $value => $optionLabel)
            <option value="{{ $value }}" {{ $selected == $value ? 'selected' : '' }}>
                {{ $optionLabel }}
            </option>
        @endforeach
    </select>

    @if ($error)
        <span class="ff-field-error">{{ $error }}</span>
    @endif

</div>
