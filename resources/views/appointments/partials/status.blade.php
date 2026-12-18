{{-- An appointment's status as a badge. --}}
@php
    $badge = ['confirmed' => 'badge-info', 'cancelled' => 'badge-neutral', 'completed' => 'badge-success', 'no_show' => 'badge-warning'][$appointment->status];
@endphp
<span class="badge {{ $badge }}">{{ $appointment->statusLabel() }}</span>
