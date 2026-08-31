@unless(request()->is('admin/*'))
<div class="lang-toggle" role="group" aria-label="Language selector">
    <button type="button" class="lang-btn" data-lang-toggle="en" aria-label="Switch to English">EN</button>
    <button type="button" class="lang-btn" data-lang-toggle="id" aria-label="Switch to Indonesian">ID</button>
</div>
@endunless
