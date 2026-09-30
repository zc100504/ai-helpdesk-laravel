{{-- SLA badge for a ticket. Usage: @include('partials.sla-badge', ['ticket' => $ticket]) --}}
@php
    $slaStatus = $ticket->sla_status;
    $slaClass  = $slaStatus === 'resolved'
        ? ($ticket->sla_breached ? 'sla-resolved-late' : 'sla-resolved')
        : 'sla-' . str_replace('_', '-', $slaStatus);
@endphp
@if ($slaStatus === 'none')
    <span class="text-muted-cell">—</span>
@else
    <span class="badge {{ $slaClass }}"
          @if ($ticket->sla_deadline) title="Deadline: {{ $ticket->sla_deadline->format('d M Y, H:i') }}" @endif>
        <span class="badge-dot"></span>{{ $ticket->sla_label }}
    </span>
@endif
