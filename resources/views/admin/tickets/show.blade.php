<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }} — {{ $ticket->subject }} — Admin Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@include('partials.icons')

<div class="admin-layout">
    @include('admin.partials.sidebar')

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
    <a href="{{ route('admin.tickets.index') }}" class="back-link">← Back to Tickets</a>

    @php
        $prediction = $ticket->mlPrediction;
        $messages   = $ticket->conversation?->messages?->sortBy('created_at') ?? collect();

        $priorityLabels = [
            'darurat' => 'Darurat', 'tinggi' => 'Tinggi',
            'sedang'  => 'Sedang',  'rendah' => 'Rendah',
        ];
        $mlStatusLabel = ['pending' => 'Pending', 'approved' => 'Approved', 'overridden' => 'Overridden'];
    @endphp

    <div class="detail-layout">

        {{-- ══════════════════════ LEFT COLUMN ══════════════════════ --}}
        <div class="detail-col-left">

            {{-- Ticket header --}}
            <div class="detail-card ticket-header-card">
                <div class="ticket-header-top">
                    <span class="ticket-id">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</span>
                    <span class="badge badge-{{ $ticket->status }}">
                        <span class="badge-dot"></span>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                    </span>
                </div>
                <h1>{{ $ticket->subject }}</h1>
                <div class="ticket-header-meta">
                    <span><strong>Dihantar:</strong> {{ $ticket->created_at->format('d M Y, H:i') }}</span>
                    @if($ticket->user_name)
                        <span><strong>Nama:</strong> {{ $ticket->user_name }}</span>
                    @endif
                    @if($ticket->user_email)
                        <span><strong>Emel:</strong> {{ $ticket->user_email }}</span>
                    @endif
                </div>
            </div>

            {{-- Conversation history --}}
            <div class="detail-card">
                <h2>Conversation History</h2>
                @if($messages->isEmpty())
                    <p class="field-row-value" style="color: var(--text-muted);">Tiada sejarah perbualan.</p>
                @else
                    <div class="chat-transcript">
                        @foreach($messages as $msg)
                            <div class="chat-bubble-row role-{{ $msg->role }}">
                                <div class="chat-bubble role-{{ $msg->role }}">
                                    <div class="chat-bubble-label">{{ $msg->role === 'user' ? 'Villager' : 'Sari' }}</div>
                                    {{ $msg->content }}
                                    @if($msg->confidence !== null || $msg->attempt > 1)
                                        <div class="chat-bubble-meta">
                                            @if($msg->confidence !== null)
                                                <span>Keyakinan: {{ round($msg->confidence * 100) }}%</span>
                                            @endif
                                            @if($msg->attempt > 1)
                                                <span>Percubaan #{{ $msg->attempt }}</span>
                                            @endif
                                        </div>
                                    @endif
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
                        By: {{ $ticket->resolvedBy?->name ?? '—' }}
                        @if($ticket->resolvedBy?->department)({{ $ticket->resolvedBy->department }})@endif
                        <br>
                        At: {{ $ticket->resolved_at?->format('d M Y, H:i') ?? '—' }}
                    </div>
                    <div class="resolution-notes">{{ $ticket->resolution_notes }}</div>
                    @include('partials.resolution-doc', ['ticket' => $ticket])
                </div>
            @endif

        </div>

        {{-- ══════════════════════ RIGHT COLUMN ══════════════════════ --}}
        <div class="detail-col-right">

            {{-- AI Recommendation --}}
            <div class="detail-card">
                <h2>AI Recommendation</h2>

                @if(!$prediction)
                    <p class="field-row-value" style="color: var(--text-muted);">Belum ada cadangan AI untuk tiket ini.</p>
                @else
                    <div class="field-row">
                        <div class="field-row-label">Category</div>
                        <div class="field-row-value">{{ $prediction->predicted_category ?? '—' }}</div>
                    </div>

                    <div class="field-row">
                        <div class="field-row-label">Priority</div>
                        <div class="field-row-value">
                            @if($prediction->predicted_priority)
                                <span class="badge badge-priority-{{ $prediction->predicted_priority }}">
                                    <span class="badge-dot"></span>{{ $priorityLabels[$prediction->predicted_priority] ?? ucfirst($prediction->predicted_priority) }}
                                </span>
                            @else
                                —
                            @endif
                        </div>
                    </div>

                    <div class="field-row">
                        <div class="field-row-label">PIC</div>
                        <div class="field-row-value">{{ $prediction->predicted_pic ?? '—' }}</div>
                    </div>

                    @if($prediction->confidence_category !== null)
                        <div class="field-row">
                            <div class="field-row-label">Category Confidence</div>
                            <div class="confidence-line">
                                <div class="confidence-track">
                                    <div class="confidence-fill" style="width: {{ round($prediction->confidence_category * 100) }}%"></div>
                                </div>
                                <span>{{ round($prediction->confidence_category * 100) }}%</span>
                            </div>
                        </div>
                    @endif

                    @if($prediction->confidence_priority !== null)
                        <div class="field-row">
                            <div class="field-row-label">Priority Confidence</div>
                            <div class="confidence-line">
                                <div class="confidence-track">
                                    <div class="confidence-fill" style="width: {{ round($prediction->confidence_priority * 100) }}%"></div>
                                </div>
                                <span>{{ round($prediction->confidence_priority * 100) }}%</span>
                            </div>
                        </div>
                    @endif

                    <div class="field-row">
                        <div class="field-row-label">ML Status</div>
                        <span class="badge badge-ml-{{ $prediction->status }}">
                            <span class="badge-dot"></span>{{ $mlStatusLabel[$prediction->status] ?? ucfirst($prediction->status) }}
                        </span>
                    </div>

                    @if($prediction->status === 'overridden')
                        <div class="admin-decision-block">
                            <div class="field-row">
                                <div class="field-row-label">Admin Category</div>
                                <div class="field-row-value">{{ $prediction->admin_category ?? '—' }}</div>
                            </div>
                            <div class="field-row">
                                <div class="field-row-label">Admin Priority</div>
                                <div class="field-row-value">
                                    @if($prediction->admin_priority)
                                        <span class="badge badge-priority-{{ $prediction->admin_priority }}">
                                            <span class="badge-dot"></span>{{ $priorityLabels[$prediction->admin_priority] ?? ucfirst($prediction->admin_priority) }}
                                        </span>
                                    @else
                                        —
                                    @endif
                                </div>
                            </div>
                            <div class="field-row">
                                <div class="field-row-label">Admin PIC</div>
                                <div class="field-row-value">{{ $prediction->admin_pic ?? '—' }}</div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            {{-- Action card --}}
            @if($prediction && $prediction->status === 'pending')
                <div class="detail-card">
                    <h2>Admin Decision</h2>

                    <form method="POST" action="{{ route('admin.tickets.approve', $ticket) }}">
                        @csrf
                        <button type="submit" class="btn-approve">✓ Approve AI Recommendation</button>
                    </form>

                    <div class="divider-or">or</div>

                    <form method="POST" action="{{ route('admin.tickets.override', $ticket) }}">
                        @csrf

                        <div class="form-group">
                            <label class="form-label">Category</label>
                            {{-- 9 consolidated categories — must match the fine-tuned
                                 model's label encoder (services/category_mapping.py) --}}
                            <select name="admin_category" class="form-select" required>
                                @foreach ([
                                    'Infrastruktur dan Pemukiman Desa',
                                    'Air Bersih dan Sanitasi',
                                    'Energi dan Penerangan',
                                    'Lingkungan Hidup',
                                    'Kesehatan dan Kesejahteraan',
                                    'Tata Kelola dan Keadilan',
                                    'Ekonomi dan Koperasi',
                                    'Pendidikan dan Pemberdayaan',
                                    'Kelembagaan Desa',
                                ] as $category)
                                    <option value="{{ $category }}"
                                        @selected($category === $ticket->mlPrediction?->predicted_category)>
                                        {{ $category }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Priority</label>
                            <select name="admin_priority" class="form-select" required>
                                <option value="darurat">Emergency (Darurat)</option>
                                <option value="tinggi">High (Tinggi)</option>
                                <option value="sedang">Medium (Sedang)</option>
                                <option value="rendah">Low (Rendah)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">PIC</label>
                            <select name="admin_pic" class="form-select" required>
                                <option value="Kasi Pelayanan">Kasi Pelayanan</option>
                                <option value="Kasi Pemerintahan">Kasi Pemerintahan</option>
                                <option value="Kasi Kesejahteraan">Kasi Kesejahteraan</option>
                                <option value="Sekretaris Desa">Sekretaris Desa</option>
                            </select>
                        </div>

                        <button type="submit" class="btn-override">Override Recommendation</button>
                    </form>
                </div>
            @elseif($prediction && in_array($prediction->status, ['approved', 'overridden']))
                @php
                    $finalCategory = $prediction->admin_category ?? $prediction->predicted_category;
                    $finalPriority = $prediction->admin_priority ?? $prediction->predicted_priority;
                    $finalPic      = $prediction->admin_pic ?? $prediction->predicted_pic;
                @endphp
                <div class="detail-card">
                    <div class="decision-confirmed">
                        <div class="decision-title">✅ Decision recorded on {{ $prediction->updated_at->format('d M Y, H:i') }}</div>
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
                            <div class="field-row-label">PIC</div>
                            <div class="field-row-value">{{ $finalPic ?? '—' }}</div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- SLA — deadline shown/entered in Bali time (WITA); stored UTC --}}
            @php
                $wita = \App\Http\Controllers\Admin\AdminTicketController::LOCAL_TZ;
                $slaLocked = in_array($ticket->status, \App\Services\SlaService::CLOSED_STATUSES, true);
            @endphp
            <div class="detail-card">
                <h2>SLA</h2>
                <div class="field-row">
                    <div class="field-row-label">Status</div>
                    <div class="field-row-value">@include('partials.sla-badge', ['ticket' => $ticket])</div>
                </div>
                <div class="field-row">
                    <div class="field-row-label">Deadline</div>
                    <div class="field-row-value">
                        {{ $ticket->sla_deadline ? $ticket->sla_deadline->copy()->setTimezone($wita)->format('d M Y, H:i') . ' WITA' : '—' }}
                    </div>
                </div>

                @if($slaLocked)
                    <p class="field-hint sla-edit-note">Deadline is locked once a ticket is resolved or closed.</p>
                @else
                    <form method="POST" action="{{ route('admin.tickets.update-sla', $ticket) }}" class="sla-edit-form">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label class="form-label" for="sla_deadline">New Deadline (WITA)</label>
                            <input type="datetime-local" id="sla_deadline" name="sla_deadline"
                                   class="form-input @error('sla_deadline') has-error @enderror"
                                   value="{{ old('sla_deadline', $ticket->sla_deadline?->copy()->setTimezone($wita)->format('Y-m-d\TH:i')) }}"
                                   min="{{ now($wita)->format('Y-m-d\TH:i') }}"
                                   required>
                            @error('sla_deadline') <div class="field-error">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="sla_reason">Reason for Change</label>
                            <input type="text" id="sla_reason" name="sla_reason"
                                   class="form-input @error('sla_reason') has-error @enderror"
                                   value="{{ old('sla_reason') }}"
                                   placeholder="e.g. Extended due to public holiday"
                                   maxlength="255" required>
                            @error('sla_reason') <div class="field-error">{{ $message }}</div> @enderror
                        </div>

                        @if($prediction && $prediction->status === 'pending')
                            <p class="field-hint sla-edit-note">Approving or overriding the AI recommendation will recalculate this deadline from the priority.</p>
                        @endif

                        <button type="submit" class="btn btn-secondary btn-block">Update SLA Deadline</button>
                    </form>
                @endif
            </div>

        </div>
    </div>

    </div>
    </main>
</div>
</body>
</html>
