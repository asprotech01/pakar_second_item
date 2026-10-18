<aside class="admin-sidebar">
    <a href="{{ route('admin.dashboard') }}" class="admin-brand-wrap" aria-label="Dashboard Admin Tilik">
        <span class="brand-mark" aria-hidden="true">T</span>
        <div class="admin-brand-text">
            <span class="admin-eyebrow">ADMIN CONSOLE</span>
            <h2>tilik<span>.</span></h2>
        </div>
    </a>

    <nav class="admin-nav" aria-label="Sidebar admin">
        <div class="admin-nav-group-title">UTAMA</div>
        <a class="admin-nav-item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">
            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
            <span class="admin-nav-text">Dashboard</span>
        </a>

        <div class="admin-nav-group-title">SISTEM PAKAR</div>
        <a class="admin-nav-item {{ request()->routeIs('admin.knowledge-base.*') && !request()->has('tab') ? 'is-active' : '' }}" href="{{ route('admin.knowledge-base.index') }}">
            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
            <span class="admin-nav-text">Basis Pengetahuan</span>
        </a>

        <div class="admin-subnav">
            <a class="admin-subnav-item {{ request()->routeIs('admin.knowledge-base.*') && request('tab') === 'rules' ? 'is-active' : '' }}" href="{{ route('admin.knowledge-base.index', ['tab' => 'rules']) }}">
                <span class="subnav-dot" aria-hidden="true"></span>
                <span>Aturan &amp; Fakta</span>
            </a>
            <a class="admin-subnav-item {{ request()->routeIs('admin.knowledge-base.*') && request('tab') === 'experts' ? 'is-active' : '' }}" href="{{ route('admin.knowledge-base.index', ['tab' => 'experts']) }}">
                <span class="subnav-dot" aria-hidden="true"></span>
                <span>Pakar &amp; Validasi</span>
            </a>
            <a class="admin-subnav-item {{ request()->routeIs('admin.knowledge-base.*') && request('tab') === 'devices' ? 'is-active' : '' }}" href="{{ route('admin.knowledge-base.index', ['tab' => 'devices']) }}">
                <span class="subnav-dot" aria-hidden="true"></span>
                <span>Katalog Perangkat</span>
            </a>
            <a class="admin-subnav-item {{ request()->routeIs('admin.knowledge-base.*') && request('tab') === 'questions' ? 'is-active' : '' }}" href="{{ route('admin.knowledge-base.index', ['tab' => 'questions']) }}">
                <span class="subnav-dot" aria-hidden="true"></span>
                <span>Instrumen Inspeksi</span>
            </a>
        </div>

        <div class="admin-nav-group-title">PINTASAN</div>
        <a class="admin-nav-item" href="{{ route('devices.index') }}">
            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                <line x1="12" y1="18" x2="12.01" y2="18"></line>
            </svg>
            <span class="admin-nav-text">Katalog Publik</span>
        </a>
        <a class="admin-nav-item" href="{{ route('dashboard') }}">
            <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                <polyline points="15 3 21 3 21 9"></polyline>
                <line x1="10" y1="14" x2="21" y2="3"></line>
            </svg>
            <span class="admin-nav-text">Ruang Kerja Pengguna</span>
        </a>
    </nav>

    <div class="admin-sidebar-footer">
        <div class="admin-user-info">
            <span class="admin-avatar">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
            <div class="admin-user-details">
                <strong>{{ Auth::user()->name }}</strong>
                <span class="admin-role-badge">Super Admin</span>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button button-quiet admin-logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
