@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'alert alert-success']) }} role="status">
        <div class="alert-content">{{ $status }}</div>
    </div>
@endif
