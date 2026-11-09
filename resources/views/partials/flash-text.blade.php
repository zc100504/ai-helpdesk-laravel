{{--
    Villager-facing flash text. Controllers flash ['en' => .., 'id' => ..]
    so lang.js can switch it like the rest of the page (<x-t>); a plain
    string (older flashes, validation errors) is shown as it is.
    Usage: @include('partials.flash-text', ['msg' => session('success')])
--}}
@if (is_array($msg))
    <x-t :en="$msg['en'] ?? ''" :id="$msg['id'] ?? ''" />
@else
    {{ $msg }}
@endif
