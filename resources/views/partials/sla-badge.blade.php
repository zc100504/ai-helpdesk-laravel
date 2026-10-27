{{-- SLA badge for a ticket (staff pages). Usage: @include('partials.sla-badge', ['ticket' => $ticket]) --}}
@php
    $slaStatus = $ticket->sla_status;
    $slaTone = match ($slaStatus) {
        'overdue'  => 'bd-tone-red',
        'at_risk'  => 'bd-tone-amber',
        'on_track' => 'bd-tone-green',
        'resolved' => $ticket->sla_breached ? 'bd-tone-rose' : 'bd-tone-green',
        default    => 'bd-tone-gray',
    };
@endphp
@if ($slaStatus === 'none')
    <span class="text-faint">—</span>
@else
    <span class="bd-badge {{ $slaTone }}"
          @if ($ticket->sla_deadline) title="Batas waktu: {{ $ticket->sla_deadline->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA" @endif>
        <span class="bd-dot" aria-hidden="true"></span>{{ $ticket->sla_label }}
    </span>
@endif
