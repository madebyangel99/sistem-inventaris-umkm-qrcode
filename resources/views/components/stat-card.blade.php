@props([
    'label' => '',
    'value' => '0',
    'meta' => '',
    'tone' => 'primary',
    'href' => null,
])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif class="stat-card {{ $href ? 'clickable' : '' }}">
    <div>
        <p class="stat-label">{{ $label }}</p>
        <p class="stat-value">{{ $value }}</p>
        @if($meta)
            <p class="stat-meta">{{ $meta }}</p>
        @endif
    </div>
    <div class="stat-icon {{ $tone }}">
        {{ $slot }}
    </div>
</{{ $tag }}>
