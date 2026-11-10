{{--
    Cloudflare Turnstile bot check. Renders nothing unless both keys are set
    (config services.turnstile). The widget adds a hidden cf-turnstile-response
    field; App\Rules\Turnstile checks it on the server. Errors show in each
    form's existing error box. Usage: @include('partials.turnstile', ['lang' => 'id'])
--}}
@if (\App\Rules\Turnstile::enabled())
    <div class="cf-turnstile" style="min-height:65px"
         data-sitekey="{{ config('services.turnstile.site_key') }}"
         data-language="{{ $lang ?? app()->getLocale() }}"
         data-theme="light"></div>
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif
