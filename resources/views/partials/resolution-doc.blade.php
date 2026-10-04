{{-- Resolution knowledge-base status (PicTicketController::syncResolution) --}}
@if($ticket->status === 'resolved' && ($ticket->drive_resolution_link || $ticket->kb_synced_at))
    <div class="resolution-doc-link">
        @if($ticket->drive_resolution_link)
            <a href="{{ $ticket->drive_resolution_link }}"
               target="_blank" rel="noopener noreferrer"
               class="btn btn-secondary btn-doc">
                📄 View Resolution Document
            </a>
        @endif
        @if($ticket->kb_synced_at)
            <span class="resolution-doc-note">
                🧠 Saved to chatbot knowledge base · {{ $ticket->kb_synced_at->format('d M Y, H:i') }}
            </span>
        @endif
    </div>
@endif
