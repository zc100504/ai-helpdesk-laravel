{{-- Resolution knowledge-base status (PicTicketController::syncResolution) — staff pages --}}
@if($ticket->status === 'resolved' && ($ticket->drive_resolution_link || $ticket->kb_synced_at))
    <div class="mt-4 flex flex-wrap items-center gap-3">
        @if($ticket->drive_resolution_link)
            <a href="{{ $ticket->drive_resolution_link }}" target="_blank" rel="noopener noreferrer" class="bd-btn bd-btn-secondary bd-btn-sm">
                @include('partials.icon', ['name' => 'file-text', 'size' => 15]) Lihat Dokumen Penyelesaian
            </a>
        @endif
        @if($ticket->kb_synced_at)
            <span class="inline-flex items-center gap-1.5 text-xs text-muted">
                @include('partials.icon', ['name' => 'book-open', 'size' => 14, 'class' => 'text-brand']) Disimpan ke Referensi Sari · {{ $ticket->kb_synced_at->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
            </span>
        @endif
    </div>
@endif
