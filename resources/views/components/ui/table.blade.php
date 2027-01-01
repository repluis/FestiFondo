@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'ff-table-wrap ff-table-wrap--bordered']) }}>
    <table class="ff-table">

        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            {{ $slot }}
        </tbody>

    </table>
</div>

{{--
    Usage:
    <x-ui.table :headers="['Name', 'Status', 'Amount', 'Date']">
        <tr style="border-bottom: 1px solid var(--color-border);">
            <td style="padding: 0.875rem 1rem; color: var(--color-text-primary);">John Doe</td>
            ...
        </tr>
    </x-ui.table>
--}}
