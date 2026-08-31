<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }} — {{ $ticket->subject }} — PIC Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@include('partials.icons')

<div class="admin-layout">
    @include('pic.layout')

    <main class="admin-main">
    <div class="admin-content">

    {{-- ── Flash messages ── --}}
    @if (session('success'))
        <div class="alert alert-success">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ── Back button ── --}}
    <a href="{{ route('pic.tickets.index') }}" class="back-link">← My Tickets</a>

    @php
        $prediction = $ticket->mlPrediction;
        $messages   = $ticket->conversation?->messages?->sortBy('created_at') ?? collect();

        $priorityLabels = [
            'darurat' => 'Darurat', 'tinggi' => 'Tinggi',
            'sedang'  => 'Sedang',  'rendah' => 'Rendah',
        ];
        $statusLabels = [
            'open'         => 'Open',
            'in_progress'  => 'In Progress',
            'resolved'     => 'Resolved',
            'Ditangguhkan' => 'On Hold',
        ];
        $finalCategory = $prediction?->admin_category ?? $prediction?->predicted_category;
        $finalPriority = $prediction?->admin_priority ?? $prediction?->predicted_priority;
    @endphp

    <div class="detail-layout">

        {{-- ══════════════════════ LEFT COLUMN ══════════════════════ --}}
        <div class="detail-col-left">

            {{-- Ticket header --}}
            <div class="detail-card ticket-header-card">
                <div class="ticket-header-top">
                    <span class="ticket-id">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</span>
                    <span class="badge badge-{{ $ticket->status }}">
                        <span class="badge-dot"></span>{{ $statusLabels[$ticket->status] ?? ucfirst($ticket->status) }}
                    </span>
                    @if($finalPriority)
                        <span class="badge badge-priority-{{ $finalPriority }}">
                            <span class="badge-dot"></span>{{ $priorityLabels[$finalPriority] ?? ucfirst($finalPriority) }}
                        </span>
                    @endif
                    @if($ticket->escalated_to === 'kepala_desa')
                        <span class="badge badge-danger">Darurat — Escalated to Kepala Desa</span>
                    @elseif($ticket->escalated_to === 'sekretaris_desa')
                        <span class="badge badge-warning">Tinggi — Monitored by Sekretaris Desa</span>
                    @endif
                </div>
                <h1>{{ $ticket->subject }}</h1>
                <div class="ticket-header-meta">
                    <span><strong>Submitted:</strong> {{ $ticket->created_at->format('d M Y, H:i') }}</span>
                    <span><strong>Villager:</strong> {{ $ticket->user_name ?? 'Anonymous' }}</span>
                    <span><strong>Phone:</strong> {{ $ticket->user_phone ?? '—' }}</span>
                </div>
            </div>

            {{-- Conversation history --}}
            <div class="detail-card">
                <h2>Conversation History</h2>
                @if($messages->isEmpty())
                    <p class="field-row-value" style="color: var(--text-muted);">No conversation history.</p>
                @else
                    <div class="chat-transcript">
                        @foreach($messages as $msg)
                            <div class="chat-bubble-row role-{{ $msg->role }}">
                                <div class="chat-bubble role-{{ $msg->role }}">
                                    <div class="chat-bubble-label">{{ $msg->role === 'user' ? 'Villager' : 'Sari' }}</div>
                                    {{ $msg->content }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Ticket description --}}
            <div class="detail-card">
                <h2>Ticket Details</h2>
                <div class="field-row">
                    <div class="field-row-label">Subject</div>
                    <div class="field-row-value">{{ $ticket->subject }}</div>
                </div>
                <div class="field-row">
                    <div class="field-row-label">Description</div>
                    <div class="field-row-value">{{ $ticket->description }}</div>
                </div>
                <div class="field-row">
                    <div class="field-row-label">Language</div>
                    <div class="field-row-value">{{ strtoupper($ticket->language ?? '—') }}</div>
                </div>
            </div>

            {{-- Resolution summary --}}
            @if($ticket->status === 'resolved')
                <div class="resolution-card">
                    <div class="resolution-header">✓ Resolved</div>
                    <div class="resolution-meta">
                        By: {{ $ticket->resolvedBy?->name }}
                        ({{ $ticket->resolvedBy?->department }})
                        <br>
                        At: {{ $ticket->resolved_at?->format('d M Y, H:i') }}
                    </div>
                    <div class="resolution-notes">{{ $ticket->resolution_notes }}</div>
                </div>
            @endif

        </div>

        {{-- ══════════════════════ RIGHT COLUMN ══════════════════════ --}}
        <div class="detail-col-right">

            {{-- Ticket Info --}}
            <div class="detail-card">
                <h2>Ticket Info</h2>

                <div class="field-row">
                    <div class="field-row-label">Category</div>
                    <div class="field-row-value">{{ $finalCategory ?? '—' }}</div>
                </div>

                <div class="field-row">
                    <div class="field-row-label">Priority</div>
                    <div class="field-row-value">
                        @if($finalPriority)
                            <span class="badge badge-priority-{{ $finalPriority }}">
                                <span class="badge-dot"></span>{{ $priorityLabels[$finalPriority] ?? ucfirst($finalPriority) }}
                            </span>
                        @else
                            —
                        @endif
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-row-label">Assigned To</div>
                    <div class="field-row-value">{{ auth()->user()->department }}</div>
                </div>

                <div class="field-row">
                    <div class="field-row-label">Department</div>
                    <div class="field-row-value">{{ auth()->user()->department }}</div>
                </div>
            </div>

            {{-- Action card --}}
            @if($ticket->status !== 'resolved')
                <div class="detail-card">
                    <h2>Actions</h2>

                    <form method="POST" action="{{ route('pic.tickets.status', $ticket) }}">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">Update Status</label>
                            <select name="status" class="form-select" required>
                                <option value="in_progress" {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>
                                    In Progress
                                </option>
                                <option value="Ditangguhkan" {{ $ticket->status === 'Ditangguhkan' ? 'selected' : '' }}>
                                    On Hold (Ditangguhkan)
                                </option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-secondary btn-block">Update Status</button>
                    </form>

                    <div class="divider-or">or</div>

                    <form method="POST" action="{{ route('pic.tickets.resolve', $ticket) }}">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">
                                Resolution Notes <span style="color:var(--danger)">*</span>
                            </label>
                            <p class="field-hint">
                                Describe what action was taken to resolve this issue. Min. 10 characters.
                            </p>
                            <textarea name="resolution_notes" rows="4" class="form-input"
                                      placeholder="Describe the resolution action taken..."
                                      required>{{ old('resolution_notes') }}</textarea>
                            @error('resolution_notes')
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary btn-block btn-resolve"
                                onclick="return confirm('Mark this ticket as resolved?')">
                            ✓ Mark as Resolved
                        </button>
                    </form>
                </div>
            @endif

        </div>
    </div>

    </div>
    </main>
</div>
</body>
</html>
