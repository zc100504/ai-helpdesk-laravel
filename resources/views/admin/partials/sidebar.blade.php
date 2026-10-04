<div class="admin-mobile-header" style="display:none">
    <div style="display:flex;align-items:center;gap:10px">
        <span style="display:flex"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href="#icon-home"/></svg></span>
        <span style="font-weight:700;font-size:15px">Admin Panel</span>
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
        <div style="font-size:12px;opacity:0.6;margin-top:2px">Admin Panel</div>
    </div>
    <nav class="sidebar-nav">
        <a href="{{ route('admin.tickets.index') }}"
           class="sidebar-nav-item {{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V8z"/>
                <line x1="13" y1="7" x2="13" y2="17" stroke-dasharray="2,2"/>
            </svg>
            Support Tickets
            <span class="sidebar-badge pulse-in">{{ $openCount ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.staff.index') }}"
           class="sidebar-nav-item {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 00-3-3.87"/>
                <path d="M16 3.13a4 4 0 010 7.75"/>
            </svg>
            <span>Manage Staff</span>
        </a>
        <a href="{{ route('admin.users.index') }}"
           class="sidebar-nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 21v-1a6 6 0 0112 0v1"/>
                <path d="M17 11l2 2 4-4"/>
            </svg>
            <span>Manage Villagers</span>
        </a>
        <a href="{{ route('admin.audit.index') }}"
           class="sidebar-nav-item {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 12h6m-6 4h6m-9 5h12a2 2 0 002-2V7a2 2 0 00-2-2H9.5L6 8.5V19a2 2 0 002 2z"/>
                <path d="M9 5v3.5H6"/>
            </svg>
            <span>Audit Logs</span>
        </a>
        <a href="{{ route('admin.ml.index') }}"
           class="sidebar-nav-item {{ request()->routeIs('admin.ml.*') ? 'active' : '' }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="5" y="5" width="14" height="14" rx="2"/>
                <rect x="9" y="9" width="6" height="6"/>
                <path d="M9 1v4M15 1v4M9 19v4M15 19v4M1 9h4M1 15h4M19 9h4M19 15h4"/>
            </svg>
            <span>ML Settings</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <div style="font-weight:600">{{ auth()->user()->name }}</div>
        <div style="opacity:0.6;font-size:12px;margin-bottom:8px">Village Admin</div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit"
                    style="background:rgba(255,255,255,0.1);color:white;border:none;padding:6px 12px;border-radius:6px;font-size:12px;cursor:pointer;width:100%">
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
