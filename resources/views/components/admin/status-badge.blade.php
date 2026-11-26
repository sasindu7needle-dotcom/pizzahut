@props(['status'])
@php
    $tone = ['baked' => 'is-green', 'finished' => 'is-gold', 'started' => 'is-red', 'registered' => 'is-gray'][$status] ?? 'is-gray';
    $label = ['started' => 'abandoned / in play'][$status] ?? $status;
@endphp
<span class="admin-badge {{ $tone }}">{{ $label }}</span>
