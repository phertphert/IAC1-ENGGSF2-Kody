@props([
    'state' => 'info',
    'title' => null,
    'icon' => null,
    'actionUrl' => null,
    'actionLabel' => null,
    'role' => null,
])
@php
    $normalized = in_array($state, ['info', 'success', 'warning', 'error', 'locked', 'pending'], true) ? $state : 'info';
    $resolvedIcon = $icon ?? match ($normalized) {
        'success' => 'check',
        'warning' => 'updates',
        'error' => 'shield',
        'locked' => 'lock',
        'pending' => 'refresh',
        default => 'info',
    };
    $resolvedRole = $role ?? match ($normalized) {
        'error', 'warning' => 'alert',
        'info', 'success', 'pending' => 'status',
        default => null,
    };
@endphp
<div {{ $attributes->class(['state-banner', "state-banner--{$normalized}"])->merge($resolvedRole ? ['role' => $resolvedRole] : []) }}>
    <span class="state-banner-icon" aria-hidden="true">
        @if($normalized === 'pending')
            <span class="state-pulse-dot"></span>
        @else
            <x-action-icon :name="$resolvedIcon"/>
        @endif
    </span>
    <div class="state-banner-body">
        @if($title)<strong class="state-banner-title">{{ $title }}</strong>@endif
        <div class="state-banner-content">{{ $slot }}</div>
    </div>
    @if($actionUrl && $actionLabel)
        <a class="button {{ $normalized === 'pending' ? 'button-play' : 'button-secondary' }} button-small state-banner-action" href="{{ $actionUrl }}">{{ $actionLabel }}</a>
    @endif
</div>
