@props([
    'variant' => 'secondary',
    'size' => 'md',
    'icon' => null,
    'iconOnly' => false,
    'type' => 'button',
])

@php
    $sizes = [
        'sm' => 'sn-btn-sm',
        'md' => 'sn-btn-md',
        'lg' => 'sn-btn-lg',
    ];

    $variants = [
        'primary' => 'sn-btn-primary',
        'secondary' => 'sn-btn-secondary',
        'danger' => 'sn-btn-danger',
        'success' => 'sn-btn-success',
        'outline' => 'sn-btn-outline',
        'outline-primary' => 'sn-btn-outline-primary',
        'outline-danger' => 'sn-btn-outline-danger',
        'ghost' => 'sn-btn-ghost',
        'ghost-primary' => 'sn-btn-ghost-primary',
        'ghost-danger' => 'sn-btn-ghost-danger',
    ];

    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $variantClass = $variants[$variant] ?? $variants['secondary'];
@endphp

<button
    {{ $attributes->class([
        'sn-btn',
        $sizeClass,
        $variantClass,
        'sn-btn-icon' => $iconOnly,
    ]) }}
    type="{{ $type }}"
>
    @if ($icon)
        <x-filament::icon :icon="$icon" class="size-4" aria-hidden="true" />
    @endif

    @if (! $iconOnly)
        {{ $slot }}
    @endif
</button>