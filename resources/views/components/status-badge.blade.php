@props([
    'status' => 'aman',
    'text' => null,
])

@php
    $normalized = strtolower($status);
    $badgeClass = match($normalized) {
        'habis' => 'badge-habis',
        'menipis', 'hampir habis' => 'badge-menipis',
        default => 'badge-aman',
    };
    $label = $text ?? match($normalized) {
        'habis' => 'Habis',
        'menipis', 'hampir habis' => 'Menipis',
        default => 'Aman',
    };
@endphp

<span class="badge {{ $badgeClass }}">
    <span style="width:6px;height:6px;border-radius:999px;background:currentColor;"></span>
    {{ $label }}
</span>
