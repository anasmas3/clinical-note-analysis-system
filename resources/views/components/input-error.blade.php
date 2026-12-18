@props(['messages'])

@if ($messages)
    @foreach ((array) $messages as $message)
        <div {{ $attributes->merge(['class' => 'form-error']) }} role="alert">{{ $message }}</div>
    @endforeach
@endif
