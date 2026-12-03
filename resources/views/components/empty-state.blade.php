@props(['icon' => 'bi-inbox', 'title' => 'Nothing here yet', 'message' => null])

<div class="empty-state">
    <i class="bi {{ $icon }}"></i>
    <p class="fw-semibold text-body">{{ $title }}</p>
    @if ($message)
        <p class="small">{{ $message }}</p>
    @endif
    @isset($action)
        <div class="mt-3">{{ $action }}</div>
    @endisset
</div>
