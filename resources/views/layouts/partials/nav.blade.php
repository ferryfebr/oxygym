@if (auth()->user()->isSuperAdmin())
    <a class="nav-item @if (request()->routeIs('admin.owners.*')) is-active @endif"
        href="{{ route('admin.owners.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.5" />
                <path d="M3 16c0-2.5 2.7-4 6-4s6 1.5 6 4" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Akun Owner</span>
    </a>

    <a class="nav-item @if (request()->routeIs('admin.retention.*')) is-active @endif"
        href="{{ route('admin.retention.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M9 2v4M4.5 5.5l2.8 2.8M3 9h4M4.5 12.5l2.8-2.8M9 16v-4M13.5 12.5l-2.8-2.8M15 9h-4M13.5 5.5L10.7 8.3"
                    stroke="currentColor" stroke-width="1.2" />
            </svg>
        </span>
        <span class="nav-label">Retensi</span>
    </a>
@else
<a class="nav-item @if (request()->routeIs('manage.dashboard', 'dashboard', 'trainer.dashboard', 'member.dashboard')) is-active @endif"
    href="{{ route('dashboard') }}">
    <span class="nav-icon">
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
            <path d="M2 2h6v6H2zM10 2h6v6h-6zM2 10h6v6H2z" stroke="currentColor" stroke-width="1.5" />
        </svg>
    </span>
    <span class="nav-label">Dasbor</span>
</a>

@can('create', App\Models\Transaction::class)
    <a class="nav-item @if (request()->routeIs('pos.index')) is-active @endif" href="{{ route('pos.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M2 4h14M2 9h14M2 14h8" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">POS</span>
    </a>
@endcan

@can('viewAny', App\Models\Transaction::class)
    <a class="nav-item @if (request()->routeIs('manage.transactions.*', 'pos.transactions.*')) is-active @endif"
        href="{{ auth()->user()->isManagement() ? route('manage.transactions.index') : route('pos.transactions.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M2 3h14v12H2zM5 7h8M5 11h5" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Transaksi</span>
    </a>
@endcan

@can('viewAny', App\Models\Trainer::class)
    <a class="nav-item @if (request()->routeIs('manage.trainers.*')) is-active @endif"
        href="{{ route('manage.trainers.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.5" />
                <path d="M3 16c0-2.5 2.7-4 6-4s6 1.5 6 4" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">PT</span>
    </a>
@endcan

@if (auth()->user()->isTrainer())
    <a class="nav-item @if (request()->routeIs('trainer.sessions.*')) is-active @endif"
        href="{{ route('trainer.sessions.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M3 4h12v12H3zM3 7h12M6 2v3M12 2v3" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Latihan PT</span>
    </a>
@endif

@can('viewAny', App\Models\Promo::class)
    <a class="nav-item @if (request()->routeIs('manage.promos.*')) is-active @endif"
        href="{{ route('manage.promos.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M2 9l4-4 10 1-1 10-4-4-5-3z" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Promo</span>
    </a>
@endcan

@can('viewAny', App\Models\Announcement::class)
    <a class="nav-item @if (request()->routeIs('manage.announcements.*')) is-active @endif"
        href="{{ route('manage.announcements.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M3 6h7l5-3v12l-5-3H3zM5 10v4" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Pengumuman</span>
    </a>
@endcan

@can('view-reports')
    <a class="nav-item @if (request()->routeIs('manage.reports.*')) is-active @endif"
        href="{{ route('manage.reports.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M3 15V8M7 15V4M11 15v-5M15 15V6" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Laporan</span>
    </a>
@endcan

@can('viewAny', App\Models\Package::class)
    <a class="nav-item @if (request()->routeIs('manage.packages.*')) is-active @endif"
        href="{{ route('manage.packages.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M2 5h14v4H2zM2 11h14v4H2z" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Paket</span>
    </a>
@endcan

@can('viewAny', App\Models\Product::class)
    <a class="nav-item @if (request()->routeIs('manage.products.*')) is-active @endif"
        href="{{ route('manage.products.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M4 6h10M4 12h10M6 3h6" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Produk</span>
    </a>
@endcan

@can('viewAny', App\Models\Member::class)
    <a class="nav-item @if (request()->routeIs('manage.members.*')) is-active @endif"
        href="{{ route('manage.members.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.5" />
                <path d="M3 16c0-2.5 2.7-4 6-4s6 1.5 6 4" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Member</span>
    </a>
@endcan

@can('viewAny', App\Models\MemberRegistration::class)
    @php
        $pendingRegistrationCount = App\Models\MemberRegistration::where('status', 'pending')->count();
    @endphp
    <a class="nav-item @if (request()->routeIs('member-registrations.*')) is-active @endif"
        href="{{ route('member-registrations.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <circle cx="7.5" cy="5.5" r="2.5" stroke="currentColor" stroke-width="1.5" />
                <path d="M2.5 15c0-2.2 2.2-3.6 5-3.6s5 1.4 5 3.6M13 2.5v5M10.5 5h5" stroke="currentColor"
                    stroke-width="1.5" stroke-linecap="round" />
            </svg>
        </span>
        <span class="nav-label">Pendaftaran</span>
        @if ($pendingRegistrationCount > 0)
            <span class="badge badge--warning" style="margin-left: auto;">{{ $pendingRegistrationCount }}</span>
        @endif
    </a>
@endcan

@can('viewAny', App\Models\CashierShift::class)
    <a class="nav-item @if (request()->routeIs('pos.shifts.*')) is-active @endif"
        href="{{ route('pos.shifts.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <circle cx="9" cy="9" r="6" stroke="currentColor" stroke-width="1.5" />
                <path d="M9 5.5V9l2.5 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
            </svg>
        </span>
        <span class="nav-label">Shift</span>
    </a>
@endcan

@can('viewAny', App\Models\User::class)
    <a class="nav-item @if (request()->routeIs('manage.users.*')) is-active @endif"
        href="{{ route('manage.users.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.5" />
                <path d="M3 16c0-2.5 2.7-4 6-4s6 1.5 6 4" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Pengguna</span>
    </a>
@endcan

@if (auth()->user()->isOwner())
    <a class="nav-item @if (request()->routeIs('manage.account.*')) is-active @endif"
        href="{{ route('manage.account.edit') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.5" />
                <path d="M3 16c0-2.5 2.7-4 6-4s6 1.5 6 4" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Akun Saya</span>
    </a>
@endif

@can('viewAny', App\Models\ActivityLog::class)
    <a class="nav-item @if (request()->routeIs('manage.logs.*')) is-active @endif"
        href="{{ route('manage.logs.index') }}">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                <path d="M4 3h10v12H4zM6 6h6M6 9h6M6 12h4" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </span>
        <span class="nav-label">Log</span>
    </a>
@endcan
@endif
