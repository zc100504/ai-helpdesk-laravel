{{--
    Villager-facing ticket status pill (Tailwind pages, light + dark).
    Usage: @include('partials.report-status', ['status' => $ticket->status])
--}}
@php
    [$en, $id, $tone] = [
        'open'         => ['Awaiting review', 'Menunggu verifikasi', 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20'],
        'in_progress'  => ['In progress',     'Sedang diproses',     'bg-sky-50 text-sky-800 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/20'],
        'resolved'     => ['Resolved',        'Selesai',             'bg-[#E8F0EA] text-[#1A4731] ring-[#1A4731]/15 dark:bg-[#1E3428] dark:text-[#8FD3AC] dark:ring-[#8FD3AC]/20'],
        'closed'       => ['Closed',          'Ditutup',             'bg-gray-100 text-gray-700 ring-gray-500/15 dark:bg-white/5 dark:text-[#B8C6BD] dark:ring-white/10'],
        'Ditangguhkan' => ['On hold',         'Ditangguhkan',        'bg-rose-50 text-rose-800 ring-rose-600/20 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-400/20'],
    ][$status] ?? [ucfirst($status), ucfirst($status), 'bg-gray-100 text-gray-700 ring-gray-500/15 dark:bg-white/5 dark:text-[#B8C6BD] dark:ring-white/10'];
@endphp
<span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap ring-1 ring-inset {{ $tone }}">
    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    <x-t :en="$en" :id="$id" />
</span>
