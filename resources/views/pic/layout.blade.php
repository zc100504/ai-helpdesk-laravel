{{--
    Shared PIC sidebar/shell. Included (not extended) inside each PIC page's
    <div class="admin-layout"> wrapper, exactly like admin/partials/sidebar
    is used on admin pages — this app doesn't use Blade layout inheritance
    anywhere else, so this partial matches the existing convention rather
    than introducing a new one just for PIC pages. It reuses the same
    .admin-layout/.admin-sidebar/.admin-mobile-header/.sidebar-backdrop
    structure and drawer script admin pages use, since PIC pages are
    visually and structurally identical to admin ones.
--}}
<div class="admin-mobile-header" style="display:none">
    <div style="display:flex;align-items:center;gap:10px">
        <span style="display:flex"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-home"/></svg></span>
        <span style="font-weight:700;font-size:15px">PIC Panel</span>
    </div>
    <div style="display:flex;align-items:center;gap:6px">
    @include('partials.notif-bell')
    <div class="admin-hamburger" onclick="toggleAdminSidebar()" aria-label="Toggle menu">
        <span></span>
        <span></span>
        <span></span>
    </div>
    </div>
</div>
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar()"></div>

<aside class="admin-sidebar batik-pattern">
    <div class="sidebar-logo" style="position:relative">
        <div style="position:absolute;top:18px;right:14px">@include('partials.notif-bell')</div>
        <div style="display:flex"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-home"/></svg></div>
        <div style="font-weight:700;font-size:15px;margin-top:4px">Desa Punggul</div>
        <div style="font-size:12px;opacity:0.6;margin-top:2px">PIC Panel</div>
    </div>
    <nav class="sidebar-nav">
        <a href="{{ route('pic.tickets.index') }}"
           class="sidebar-nav-item {{ request()->routeIs('pic.tickets.*') ? 'active' : '' }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V8z"/>
                <line x1="13" y1="7" x2="13" y2="17" stroke-dasharray="2,2"/>
            </svg>
            My Tickets
        </a>
    </nav>
    <div class="sidebar-footer">
        <div style="font-weight:600;font-size:14px">
            {{ auth()->user()->name }}
        </div>
        <div style="color:var(--gold-light);font-size:12px;margin-bottom:8px">
            {{ auth()->user()->department }}
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-logout">
                Log Out
            </button>
        </form>
    </div>
</aside>

<script>
function toggleAdminSidebar() {
    const sidebar = document.querySelector('.admin-sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    sidebar.classList.toggle('open');
    backdrop.classList.toggle('open');
    document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
}
</script>
