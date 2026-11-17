@props([
    'active' => true,
])

@php
    $isActive = (bool) $active;
@endphp

<span {{ $attributes->merge(['class' => 'pill ' . ($isActive ? 'pill-active' : 'pill-inactive')]) }}>
    <span class="pill-dot"></span>
    {{ $isActive ? 'Active' : 'Inactive' }}
</span>

