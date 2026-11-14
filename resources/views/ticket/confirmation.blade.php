<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>Laporan Diterima | Bantu Desa</title>
    <style>
        body {
            background: var(--cream);
            background-image: radial-gradient(circle at 20% 80%, rgba(200,150,30,0.06) 0%, transparent 50%),
                              radial-gradient(circle at 80% 20%, rgba(44,106,79,0.06) 0%, transparent 50%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
        }

        .confirm-card {
            width: 100%;
            max-width: 460px;
            background: var(--cream-card);
            border: 1px solid var(--cream-border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 40px rgba(44,26,14,0.10), 0 2px 8px rgba(44,26,14,0.06);
            text-align: center;
            animation: scaleIn 0.4s ease;
        }

        .confirm-header {
            background: var(--forest);
            padding: 36px 28px 30px;
            position: relative;
            overflow: hidden;
        }
        .confirm-header::after {
            content: '';
            position: absolute;
            right: -20px; top: -20px;
            width: 130px; height: 130px;
            border-radius: 50%;
            background: rgba(200,150,30,0.10);
            pointer-events: none;
        }
        .confirm-header .lang-toggle { position: absolute; top: 16px; right: 16px; z-index: 2; }
        .confirm-icon {
            width: 60px; height: 60px;
            border-radius: 50%;
            background: rgba(255,255,255,0.12);
            border: 2px solid var(--gold);
            display: flex; align-items: center; justify-content: center;
            font-size: 28px;
            margin: 0 auto 14px;
            position: relative; z-index: 1;
        }
        .confirm-header h1 {
            font-size: 19px;
            font-weight: 700;
            color: #fff;
            position: relative; z-index: 1;
        }

        .confirm-body { padding: 26px 28px 30px; }

        .ticket-ref {
            display: inline-block;
            background: #fff;
            border: 1.5px solid var(--gold);
            border-radius: 10px;
            padding: 10px 22px;
            font-size: 18px;
            font-weight: 700;
            color: var(--forest);
            letter-spacing: 1px;
            margin-bottom: 18px;
        }

        .confirm-body p {
            font-size: 13.5px;
            color: var(--text-secondary);
            line-height: 1.7;
            margin-bottom: 14px;
        }
        .confirm-body p:last-of-type { margin-bottom: 0; }

        .subject-recap {
            background: #fff;
            border: 1px solid var(--cream-border);
            border-radius: 10px;
            padding: 12px 16px;
            margin: 18px 0;
            text-align: left;
        }
        .subject-recap .label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: var(--text-muted);
            margin-bottom: 4px;
        }
        .subject-recap .value {
            font-size: 13.5px;
            color: var(--text-primary);
            font-weight: 600;
        }

        .home-btn {
            display: inline-block;
            margin-top: 20px;
            background: var(--forest);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 12px 26px;
            font-family: 'Nunito', sans-serif;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.15s;
        }
        .home-btn:hover { background: var(--forest-mid); }
        .confirm-actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 20px; }
        .confirm-actions .home-btn { margin-top: 0; }
        .home-btn.secondary { background: #fff; color: var(--forest); border: 1.5px solid var(--forest); }
        .home-btn.secondary:hover { background: var(--cream); }
    </style>
</head>
<body>
    <div class="confirm-card">
        <div class="confirm-header">
            @include('partials.lang-toggle')
            <div class="confirm-icon">✅</div>
            {{-- Indonesian + English (was Malay, DEF-5); <x-t> follows the EN/ID toggle --}}
            <x-t tag="h1" en="Your report has been received" id="Laporan Anda sudah diterima" />
        </div>

        <div class="confirm-body">
            <div class="ticket-ref">#{{ str_pad($ticket->id, 3, '0', STR_PAD_LEFT) }}</div>

            {{-- :en/:id pass the raw name; the component escapes it once --}}
            <x-t tag="p"
                 :en="'Thank you, ' . $ticket->user_name . '. Your report has been recorded and will be reviewed by the Desa Punggul office.'"
                 :id="'Terima kasih, ' . $ticket->user_name . '. Laporan Anda sudah dicatat dan akan ditinjau oleh petugas Desa Punggul.'" />

            <div class="subject-recap">
                <x-t class="label" tag="div" en="Report subject" id="Judul laporan" />
                <div class="value">{{ $ticket->subject }}</div>
            </div>

            <x-t tag="p"
                 en="Follow its progress in My Reports — you will get a notification when its status changes."
                 id="Pantau perkembangannya di Laporan Saya — Anda akan mendapat notifikasi saat statusnya berubah." />

            {{-- DEF-2: back to where the report started (a chat or My Reports) --}}
            <div class="confirm-actions">
                <a href="{{ route('my.reports.show', $ticket) }}" class="home-btn"><x-t en="View report" id="Lihat Laporan" /></a>
                @if ($ticket->conversation_id)
                    <a href="{{ route('chat.open', $ticket->conversation_id) }}" class="home-btn secondary"><x-t en="Back to Sari" id="Kembali ke Sari" /></a>
                @else
                    <a href="{{ route('my.reports') }}" class="home-btn secondary"><x-t en="Back to My Reports" id="Kembali ke Laporan Saya" /></a>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
