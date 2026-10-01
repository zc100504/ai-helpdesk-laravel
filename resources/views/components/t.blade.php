{{--
    Bilingual text: rendered server-side in the session locale (SetLocale),
    and carries data-en / data-id so lang.js can switch it client-side.
    Usage: <x-t en="My Reports" id="Laporan Saya" />   (optional tag="p")
--}}
@props(['en', 'id', 'tag' => 'span'])
<{{ $tag }} data-en="{{ $en }}" data-id="{{ $id }}" {{ $attributes }}>{{ app()->getLocale() === 'en' ? $en : $id }}</{{ $tag }}>
