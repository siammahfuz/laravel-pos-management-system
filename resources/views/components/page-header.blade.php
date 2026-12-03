@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

<div class="page-header">
    <div>
        <h1>{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-secondary mb-0 small">{{ $subtitle }}</p>
        @endif
        @if (!empty($breadcrumbs))
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    @foreach ($breadcrumbs as $label => $url)
                        @if (is_int($label))
                            <li class="breadcrumb-item active" aria-current="page">{{ $url }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>
    @isset($actions)
        <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
