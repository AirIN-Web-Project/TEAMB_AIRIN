@props([
    'priority' => 'low',
])

@php
    $priority = strtolower($priority ?? 'low');
    $config = match($priority) {
        'urgent' => ['label' => 'Urgent', 'class' => 'pill-urgent'],
        'high'   => ['label' => 'High',   'class' => 'pill-high'],
        'medium' => ['label' => 'Medium', 'class' => 'pill-medium'],
        default  => ['label' => 'Low',    'class' => 'pill-low'],
    };
@endphp

<span {{ $attributes->merge(['class' => 'pill ' . $config['class']]) }}>
    <span class="pill-dot"></span>
    {{ $config['label'] }}
</span>

