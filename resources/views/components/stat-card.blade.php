@props(['label', 'value', 'icon' => 'bi-graph-up', 'tone' => 'primary', 'meta' => null, 'href' => null])

<div class="card stat-card">
    <div class="d-flex align-items-start justify-content-between">
        <div>
            <div class="stat-label">{{ $label }}</div>
            <div class="stat-value">{{ $value }}</div>
        </div>
        <span class="stat-icon soft-{{ $tone }}"><i class="bi {{ $icon }}"></i></span>
    </div>
    @if ($meta)
        <div class="stat-meta">{{ $meta }}</div>
    @endif
    @if ($href)
        <a href="{{ $href }}" class="stretched-link" aria-label="{{ $label }}"></a>
    @endif
</div>
