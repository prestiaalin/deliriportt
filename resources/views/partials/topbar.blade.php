<header class="dp-topbar">
    <button class="btn btn-light btn-icon d-lg-none" type="button" data-dp-toggle="sidebar" aria-label="Buka menu">
        <i class="bi bi-list fs-5"></i>
    </button>

    <div class="me-auto min-w-0">
        <nav aria-label="breadcrumb" class="d-none d-sm-block">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">AeroTrack</a></li>
                @hasSection('breadcrumb')
                    @yield('breadcrumb')
                @else
                    <li class="breadcrumb-item active">@yield('title', 'Dashboard')</li>
                @endif
            </ol>
        </nav>
        <h1 class="page-title text-truncate">
            @hasSection('heading')
                @yield('heading')
            @else
                @yield('title', 'Dashboard')
            @endif
        </h1>
    </div>

    <div class="d-none d-md-flex align-items-center text-muted small me-2">
        <i class="bi bi-calendar3 me-2"></i>{{ \App\Support\Tanggal::indo(now()) }}
    </div>

    <div class="dropdown">
        <button class="btn btn-light d-flex align-items-center gap-2 py-1 ps-1 pe-2 rounded-pill" data-bs-toggle="dropdown" aria-expanded="false">
            <x-avatar :user="$authUser" size="sm" />
            <span class="d-none d-sm-inline text-start lh-sm">
                <span class="d-block fw-semibold small">{{ \Illuminate\Support\Str::limit($authUser->nama, 22) }}</span>
                <span class="d-block text-muted" style="font-size:.7rem">{{ $authUser->role_label }}</span>
            </span>
            <i class="bi bi-chevron-down small"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
            <li class="px-3 py-2 small text-muted">{{ $authUser->email ?: $authUser->username }}</li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-pencil-square me-2"></i>Edit Profil</a></li>
            <li><a class="dropdown-item" href="{{ route('profile.password') }}"><i class="bi bi-shield-lock me-2"></i>Ubah Password</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                </form>
            </li>
        </ul>
    </div>
</header>
