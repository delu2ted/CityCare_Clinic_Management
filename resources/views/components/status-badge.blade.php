@props(['status', 'void' => false])
@php
    $map = [
        'scheduled' => 'bg-primary', 'completed' => 'bg-success', 'cancelled' => 'bg-secondary',
        'no_show' => 'bg-warning text-dark', 'pending' => 'bg-warning text-dark',
        'paid' => 'bg-success', 'partially_paid' => 'bg-info text-dark',
        'refunded' => 'bg-dark', 'void' => 'bg-danger',
    ];
    $key = $void ? 'void' : $status;
@endphp
<span class="badge {{ $map[$key] ?? 'bg-secondary' }}">{{ ucfirst(str_replace('_', ' ', $key)) }}</span>