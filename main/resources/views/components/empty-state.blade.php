@props([
    'title',
    'description',
    'actionUrl' => null,
    'actionLabel' => null,
    'icon' => 'spark',
    'eyebrow' => null,
    'secondaryUrl' => null,
    'secondaryLabel' => null,
])
<section {{ $attributes->class('empty-state catalog-empty') }}>
    <span class="empty-state-badge" aria-hidden="true"><x-action-icon :name="$icon"/></span>
    @if($eyebrow)<p class="overline empty-state-eyebrow">{{ $eyebrow }}</p>@endif
    <h2>{{ $title }}</h2>
    <p>{{ $description }}</p>
    @if(($actionUrl && $actionLabel) || ($secondaryUrl && $secondaryLabel))
        <div class="empty-state-actions">
            @if($actionUrl && $actionLabel)<a class="button button-secondary" href="{{ $actionUrl }}">{{ $actionLabel }}</a>@endif
            @if($secondaryUrl && $secondaryLabel)<a class="quiet-link" href="{{ $secondaryUrl }}">{{ $secondaryLabel }}</a>@endif
        </div>
    @endif
</section>
