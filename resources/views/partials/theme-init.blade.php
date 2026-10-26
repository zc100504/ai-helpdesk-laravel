{{--
    Light/dark theme for the Tailwind villager pages that carry dark: styles
    (chat, ticket/create, account/*). Include in <head> BEFORE the body
    paints so there's no light flash. Choice lives in localStorage
    'bd-theme' = light | dark | system (default light, per browser).
    window.bdSetTheme(value) is what Settings → Tampilan calls.
--}}
<script>
(function () {
    var root = document.documentElement;
    var system = window.matchMedia('(prefers-color-scheme: dark)');
    var choice;
    try { choice = localStorage.getItem('bd-theme'); } catch (e) {}

    function apply() {
        var dark = choice === 'dark' || (choice === 'system' && system.matches);
        root.classList.toggle('dark', dark);
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.content = dark ? '#0F1512' : '#1A4731';
    }

    apply();
    system.addEventListener('change', apply);
    window.bdTheme = function () { return choice || 'light'; };
    window.bdSetTheme = function (value) {
        choice = value;
        try { localStorage.setItem('bd-theme', value); } catch (e) {}
        apply();
    };
})();
</script>
