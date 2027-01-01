@props([
    'items' => [],  {{-- [['label' => 'Home', 'url' => '/'], ['label' => 'Current']] --}}
])

<nav aria-label="breadcrumb" {{ $attributes->merge(['class' => 'ff-breadcrumb']) }}>
    @foreach ($items as $index => $item)

        @if (!$loop->last)
            <a href="{{ $item['url'] ?? '#' }}" class="ff-breadcrumb-link">
                {{ $item['label'] }}
            </a>
            <span class="ff-breadcrumb-sep" aria-hidden="true">/</span>
        @else
            <span class="ff-breadcrumb-current">{{ $item['label'] }}</span>
        @endif

    @endforeach
</nav>
