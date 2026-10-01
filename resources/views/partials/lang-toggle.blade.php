@unless(request()->is('admin/*'))
{{-- lang.js switches the page on click; lang-sync.js saves it to the session.
     The active class is rendered from the session locale, then kept in
     step by lang.js. Safe to include more than once per page. --}}
<div class="lang-toggle" role="group" aria-label="Language selector">
    <button type="button" class="lang-btn {{ app()->getLocale() === 'en' ? 'active' : '' }}"
            data-lang-toggle="en" aria-label="Switch to English">EN</button>
    <button type="button" class="lang-btn {{ app()->getLocale() === 'id' ? 'active' : '' }}"
            data-lang-toggle="id" aria-label="Switch to Indonesian">ID</button>
</div>
@endunless
