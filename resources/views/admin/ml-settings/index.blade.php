<!DOCTYPE html>
<html lang="ms">
<head>
    @include('layouts.head')
    <title>ML Settings — Admin Desa Punggul</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@include('partials.icons')

@php
    $tickets   = $mlStatus['labelled_tickets'] ?? [];
    $approved  = $tickets['approved'] ?? 0;
    $overridden = $tickets['overridden'] ?? 0;
    $total     = $tickets['total'] ?? ($approved + $overridden);
    $required  = $mlStatus['min_tickets_required'] ?? 50;
    $weight    = $mlStatus['real_data_weight'] ?? 3;
    $progress  = $required > 0 ? min(100, round($total / $required * 100)) : 100;
    $ready     = $total >= $required;
    $running   = ($mlStatus['status'] ?? null) === 'running';
    $history   = $mlStatus['retrain_history'] ?? [];

    $models = [
        'category' => ['label' => 'Category Classifier', 'icon' => '🏷️', 'good' => 0.75,
                       'desc' => 'Fine-tuned IndoBERT · 9 categories'],
        'priority' => ['label' => 'Priority Classifier', 'icon' => '⚡', 'good' => 0.70,
                       'desc' => 'Fine-tuned IndoBERT · 4 levels'],
        'pic'      => ['label' => 'PIC Classifier',      'icon' => '👤', 'good' => 0.75,
                       'desc' => 'Frozen IndoBERT + LinearSVC · 4 departments'],
    ];
@endphp

<div class="admin-layout">
    @include('admin.partials.sidebar')

    <main class="admin-main">
    <div class="admin-content">

    {{-- ── Page header ── --}}
    <div class="page-header">
        <div>
            <h1>ML Triage Settings</h1>
            <p class="page-subtitle">Models that classify new tickets by category, priority and PIC</p>
        </div>
    </div>

    {{-- ── Flash messages ── --}}
    @if (session('success'))
        <div class="alert alert-success">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning">
            <span>⚠️</span>
            <span>{{ session('warning') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ── Live retrain progress (polled) ── --}}
    @if ($activeJobId)
        <div class="alert alert-info" id="retrain-progress" data-job="{{ $activeJobId }}">
            <span class="ml-spinner" aria-hidden="true"></span>
            <span>
                <strong>Retraining</strong> (job {{ $activeJobId }}) —
                <span id="retrain-stage">checking progress…</span>
            </span>
        </div>
    @endif

    {{-- ── Current models ── --}}
    <div class="detail-card">
        <h2>Current Models</h2>
        @if ($health && ($health['models'] ?? null))
            @if (($health['status'] ?? null) !== 'ok')
                <div class="alert alert-error">
                    <span>⚠️</span>
                    <span>One or more model files are missing on the ML server.</span>
                </div>
            @endif
            <div class="ml-model-grid">
                @foreach ($models as $key => $meta)
                    @php
                        $m  = $health['models'][$key] ?? [];
                        $f1 = $m['f1'] ?? null;
                    @endphp
                    <div class="analytics-card {{ ($m['exists'] ?? false) ? '' : 'analytics-card-warning' }}">
                        <div class="analytics-icon analytics-icon-ml">{{ $meta['icon'] }}</div>
                        <div class="analytics-content">
                            <div class="analytics-number {{ $f1 !== null && $f1 >= $meta['good'] ? 'ml-f1-good' : 'ml-f1-warn' }}">
                                {{ $f1 !== null ? number_format($f1 * 100, 1) . '%' : '—' }}
                            </div>
                            <div class="analytics-label">{{ $meta['label'] }}</div>
                            <div class="analytics-sub">F1 · {{ $meta['desc'] }}</div>
                            <div class="ml-model-file" title="{{ $m['file'] ?? '' }}">{{ $m['file'] ?? '—' }}</div>
                            @if ($key !== 'pic' && isset($mlStatus['current_champions'][$key]['trained_at']))
                                <div class="analytics-sub">
                                    Trained: {{ $mlStatus['current_champions'][$key]['trained_at'] === 'initial'
                                        ? 'initial fine-tuning'
                                        : $mlStatus['current_champions'][$key]['trained_at'] }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="ml-device">
                Running on <strong>{{ strtoupper($health['device'] ?? 'cpu') }}</strong>
            </div>
        @else
            <div class="alert alert-warning">
                <span>⚠️</span>
                <span>ML service is unavailable. Make sure the Python server is running on port 8001.</span>
            </div>
        @endif
    </div>

    {{-- ── Training data ── --}}
    <div class="detail-card">
        <h2>Training Data</h2>
        @if ($mlStatus && !isset($tickets['error']))
            <div class="analytics-grid">
                <div class="analytics-card">
                    <div class="analytics-icon analytics-icon-resolve">✓</div>
                    <div class="analytics-content">
                        <div class="analytics-number">{{ $approved }}</div>
                        <div class="analytics-label">Approved</div>
                        <div class="analytics-sub">ML prediction confirmed</div>
                    </div>
                </div>
                <div class="analytics-card">
                    <div class="analytics-icon analytics-icon-ml">✎</div>
                    <div class="analytics-content">
                        <div class="analytics-number">{{ $overridden }}</div>
                        <div class="analytics-label">Overridden</div>
                        <div class="analytics-sub">Corrected by admin</div>
                    </div>
                </div>
                <div class="analytics-card">
                    <div class="analytics-icon analytics-icon-total">Σ</div>
                    <div class="analytics-content">
                        <div class="analytics-number">{{ $total }}</div>
                        <div class="analytics-label">Total Labelled</div>
                        <div class="analytics-sub">Usable as training data</div>
                    </div>
                </div>
                <div class="analytics-card">
                    <div class="analytics-icon analytics-icon-pending">⚑</div>
                    <div class="analytics-content">
                        <div class="analytics-number">{{ $required }}</div>
                        <div class="analytics-label">Minimum Required</div>
                        <div class="analytics-sub">Before retraining is allowed</div>
                    </div>
                </div>
            </div>

            <div class="dist-row">
                <div class="dist-bar-track">
                    <div class="dist-bar-fill" style="width: {{ $progress }}%; background: {{ $ready ? 'var(--success)' : 'var(--gold)' }}"></div>
                </div>
                <div class="dist-count" style="width:auto">
                    {{ $total }} / {{ $required }}
                    @if ($ready)
                        <span class="badge badge-resolved"><span class="badge-dot"></span>Ready</span>
                    @endif
                </div>
            </div>
        @else
            <p class="ml-muted">Unable to fetch training data status from the ML service.</p>
        @endif
    </div>

    {{-- ── Retrain ── --}}
    <div class="detail-card">
        <h2>Retrain Models</h2>
        <p class="ml-text">
            Retraining combines the {{ $total }} labelled tickets above with the synthetic
            training dataset, weighting real tickets {{ $weight }}× in training. Each new
            category and priority model is scored against the current champion on the
            <strong>same held-out test set</strong>, and only replaces it if its F1 is higher.
            The PIC model is not retrained.
        </p>

        @if ($running || $activeJobId)
            <button class="btn btn-secondary" disabled>Retraining in progress…</button>
        @elseif ($ready && $mlStatus)
            <form method="POST" action="{{ route('admin.ml.retrain') }}"
                  onsubmit="return confirm('Start retraining? It runs in the background on the ML server and can take an hour or more.')">
                @csrf
                <button type="submit" class="btn btn-primary">🔄 Retrain Models</button>
            </form>
        @else
            <button class="btn btn-secondary" disabled>
                🔄 Retrain Models{{ $mlStatus ? ' (need ' . max(0, $required - $total) . ' more tickets)' : '' }}
            </button>
        @endif

        <p class="ml-note">
            <strong>Note:</strong> training runs on the ML server's GPU and can take an hour
            or more. Ticket classification keeps working, but may be slower until it finishes.
        </p>
    </div>

    {{-- ── History ── --}}
    @if (!empty($history))
        <div class="table-card">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category F1 (champion → new)</th>
                        <th>Priority F1 (champion → new)</th>
                        <th>Real Tickets</th>
                        <th>Duration</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $run)
                        <tr>
                            <td data-label="Date">
                                {{ isset($run['timestamp']) ? \Carbon\Carbon::parse($run['timestamp'])->format('d M Y, H:i') : '—' }}
                            </td>
                            @foreach (['category', 'priority'] as $key)
                                @php $r = $run[$key] ?? []; @endphp
                                <td data-label="{{ ucfirst($key) }} F1">
                                    {{ isset($r['champion_f1']) ? number_format($r['champion_f1'] * 100, 1) . '%' : '—' }}
                                    →
                                    {{ isset($r['challenger_f1']) ? number_format($r['challenger_f1'] * 100, 1) . '%' : '—' }}
                                    @if ($r['deployed'] ?? false)
                                        <span class="badge badge-resolved"><span class="badge-dot"></span>Deployed</span>
                                    @else
                                        <span class="badge badge-closed"><span class="badge-dot"></span>Kept</span>
                                    @endif
                                </td>
                            @endforeach
                            <td data-label="Real Tickets">{{ $run['real_tickets_used'] ?? '—' }}</td>
                            <td data-label="Duration">
                                {{ isset($run['elapsed_seconds']) ? round($run['elapsed_seconds'] / 60) . ' min' : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    </div>
    </main>
</div>

@if ($activeJobId)
<script>
(function () {
    const box   = document.getElementById('retrain-progress');
    const stage = document.getElementById('retrain-stage');
    const url   = @json(route('admin.ml.status')) + '?job_id=' + encodeURIComponent(box.dataset.job);

    const labels = {
        started:             'starting…',
        exporting:           'exporting labelled tickets…',
        training_category:   'training category model…',
        evaluating_category: 'comparing category model with champion…',
        training_priority:   'training priority model…',
        evaluating_priority: 'comparing priority model with champion…',
    };

    function finish(cls, text) {
        clearInterval(timer);
        box.className = 'alert ' + cls;
        box.querySelector('.ml-spinner')?.remove();
        stage.textContent = text;
    }

    function outcome(r, name) {
        if (!r) return '';
        return r.deployed
            ? name + ' improved (' + (r.challenger_f1 * 100).toFixed(1) + '%) and deployed'
            : name + ' kept current champion';
    }

    function poll() {
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                const s = data.status;
                if (labels[s]) {
                    stage.textContent = labels[s];
                } else if (s === 'complete') {
                    const res = data.result || {};
                    finish('alert-success', 'complete — '
                        + outcome(res.category, 'Category') + '; '
                        + outcome(res.priority, 'Priority') + '. Refreshing…');
                    setTimeout(() => location.reload(), 4000);
                } else if (s === 'skipped') {
                    finish('alert-warning', 'skipped — ' + ((data.result || {}).reason || ''));
                } else if (s === 'error') {
                    finish('alert-error', 'failed — ' + ((data.result || {}).error || data.error || 'unknown error'));
                } else if (s === 'already_running') {
                    finish('alert-warning', 'another retrain was already running.');
                } else if (s === 'not_found') {
                    finish('alert-warning', 'job no longer tracked (ML server restarted?).');
                }
            })
            .catch(() => { stage.textContent = 'ML service unreachable, retrying…'; });
    }

    const timer = setInterval(poll, 10000);
    poll();
})();
</script>
@endif
</body>
</html>
