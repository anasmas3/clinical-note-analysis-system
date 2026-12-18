{{-- A note's status as a badge: draft, analysed, reviewed or failed (SDD 6.7). --}}
@php
    $badge = ['draft' => 'badge-neutral', 'analyzed' => 'badge-primary', 'reviewed' => 'badge-success', 'failed' => 'badge-error'][$status] ?? 'badge-neutral';
    $label = ['draft' => 'Draft', 'analyzed' => 'Analysed', 'reviewed' => 'Reviewed', 'failed' => 'Analysis failed'][$status] ?? ucfirst($status);
@endphp
<span class="badge {{ $badge }}">{{ $label }}</span>
