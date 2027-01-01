@props([
    'variant' => 'primary',  {{-- primary | secondary | accent | ghost | danger --}}
    'size'    => 'md',       {{-- sm | md | lg --}}
    'type'    => 'button',
])

@php
    $allowedVariants = ['primary', 'secondary', 'accent', 'ghost', 'danger'];
    $allowedSizes    = ['sm', 'md', 'lg'];
    $btnVariant      = in_array($variant, $allowedVariants, true) ? $variant : 'primary';
    $btnSize         = in_array($size, $allowedSizes, true) ? $size : 'md';
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->class(['ff-btn', "ff-btn--{$btnVariant}", "ff-btn--{$btnSize}"]) }}
>
    {{ $slot }}
</button>
