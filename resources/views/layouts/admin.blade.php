<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Admin ArenaSports' }}</title>

    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preload" href="{{ asset('admin-ui.css') }}?v={{ @filemtime(public_path('admin-ui.css')) }}" as="style">
    <link rel="stylesheet" href="{{ asset('admin-ui.css') }}?v={{ @filemtime(public_path('admin-ui.css')) }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.ico') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        @keyframes bellShake {
            0%, 100% { transform: rotate(0); }
            20%, 60% { transform: rotate(-15deg); }
            40%, 80% { transform: rotate(15deg); }
        }
        .bell-shake i {
            animation: bellShake 0.6s ease;
            color: #10b981 !important;
        }
        .notif-badge.badge-bounce {
            transform: scale(1.3);
            transition: transform 0.3s ease;
        }

        /* Soft-tinted SaaS action buttons (global admin) */
        .btn-action-soft{
            display:inline-flex;align-items:center;justify-content:center;gap:6px;
            padding:6px 12px;font-size:12.5px;font-weight:600;border-radius:8px;
            line-height:1.25;text-decoration:none;transition:all .15s ease;
            cursor:pointer;white-space:nowrap;border:1px solid transparent;background:#fff;
            box-shadow:none;
        }
        .btn-action-soft i{font-size:12px;line-height:1;}
        .btn-action-soft:hover{text-decoration:none;}
        .btn-soft-slate{background-color:#f8fafc;color:#334155;border-color:#cbd5e1;}
        .btn-soft-slate:hover{background-color:#f1f5f9;border-color:#94a3b8;color:#0f172a;}
        .btn-soft-emerald{background-color:#ecfdf5;color:#047857;border-color:#a7f3d0;}
        .btn-soft-emerald:hover{background-color:#d1fae5;border-color:#6ee7b7;color:#065f46;}
        .btn-soft-amber{background-color:#fffbeb;color:#b45309;border-color:#fde68a;}
        .btn-soft-amber:hover{background-color:#fef3c7;border-color:#fcd34d;color:#92400e;}
        .btn-soft-rose{background-color:#fff1f2;color:#be123c;border-color:#fecdd3;}
        .btn-soft-rose:hover{background-color:#ffe4e6;border-color:#fda4af;color:#9f1239;}
        .btn-soft-sky{background-color:#f0f9ff;color:#0369a1;border-color:#bae6fd;}
        .btn-soft-sky:hover{background-color:#e0f2fe;border-color:#7dd3fc;color:#075985;}
    </style>
    @yield('head')
    <link rel="stylesheet" href="{{ asset('arena-reference.css') }}">
</head>
<body class="admin-body">
@php
    /*
     * Gunakan data pengguna dari controller jika tersedia.
     * Jika tidak, gunakan pengguna dari session yang sedang login.
     */
    if (empty($adminUser) && session()->has('admin_user_id')) {
        $adminUser = \App\Models\User::find(session('admin_user_id'));
    }
    $adminUser = $adminUser ?? auth()->user();

    $adminRole = $adminUser?->role
        ?? session('admin_role', '');

    $isSuperAdmin = $adminRole === 'superadmin';
    $isAdmin = in_array($adminRole, ['admin', 'superadmin', 'venue_admin'], true);
    $isVenueAdmin = $adminRole === 'venue_admin';

    $pendingReviewCount = $pendingReviewCount ?? 0;
    $pendingPaymentCount = $pendingPaymentCount ?? 0;
    $totalNotificationCount = $totalNotificationCount ?? 0;
    $unreadNotificationCount = $unreadNotificationCount ?? $totalNotificationCount;
    $actionSummary = $actionSummary ?? collect();
    $notifications = $notifications ?? [];
@endphp

<div class="admin-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-circle" style="overflow: hidden; padding: 0;">
                <img
                    src="{{ asset('favicon.ico') }}"
                    alt="Logo ArenaSports"
                    style="width: 100%; height: 100%; object-fit: cover; display: block;"
                >
            </div>

            <div class="brand-copy">
                <div class="brand-title">ArenaSports</div>
                <div class="brand-sub">Admin Control Panel</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
               href="{{ route('admin.dashboard') }}">
                <span class="menu-icon"><i class="fa-solid fa-table-cells-large"></i></span>
                <span class="label">Dashboard</span>
            </a>

            @if($isSuperAdmin)
                <a class="sidebar-link {{ request()->routeIs('admin.venue-applications*') ? 'active' : '' }}" href="{{ route('admin.venue-applications') }}">
                    <span class="menu-icon"><i class="fa-solid fa-store"></i></span>
                    <span class="label">Request Admin Venue</span>
                    @if(($pendingVenueApplicationsCount ?? 0) > 0)<span class="menu-badge">{{ $pendingVenueApplicationsCount }}</span>@endif
                </a>
                <a class="sidebar-link {{ request()->routeIs('admin.venue-withdrawals*') ? 'active' : '' }}" href="{{ route('admin.venue-withdrawals') }}">
                    <span class="menu-icon"><i class="fa-solid fa-money-bill-transfer"></i></span>
                    <span class="label">Penarikan Saldo</span>
                    @if(($pendingWithdrawalsCount ?? 0) > 0)<span class="menu-badge">{{ $pendingWithdrawalsCount }}</span>@endif
                </a>
                <a class="sidebar-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}"
                   href="{{ route('admin.users') }}">
                    <span class="menu-icon"><i class="fa-solid fa-circle-user"></i></span>
                    <span class="label">Management User</span>
                </a>
            @endif

            @if($isVenueAdmin)
                <a class="sidebar-link {{ request()->routeIs('admin.venue-register*') ? 'active' : '' }}" href="{{ route('admin.venue-register') }}"><span class="menu-icon"><i class="fa-solid fa-circle-plus"></i></span><span class="label">Daftarkan Venue Baru</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.venue-profile*') ? 'active' : '' }}" href="{{ route('admin.venue-profile') }}"><span class="menu-icon"><i class="fa-solid fa-store"></i></span><span class="label">Profil Venue</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.venue-finance*') ? 'active' : '' }}" href="{{ route('admin.venue-finance') }}"><span class="menu-icon"><i class="fa-solid fa-wallet"></i></span><span class="label">Penarikan Saldo</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.courts*') ? 'active' : '' }}"
                   href="{{ route('admin.courts') }}">
                    <span class="menu-icon"><i class="fa-solid fa-vector-square"></i></span>
                    <span class="label">Management Lapangan</span>
                </a>
            @endif
            @if($isSuperAdmin)
                <a class="sidebar-link {{ request()->routeIs('admin.venues.manage*') ? 'active' : '' }}"
                   href="{{ route('admin.venues.manage') }}">
                    <span class="menu-icon"><i class="fa-solid fa-building-circle-check"></i></span>
                    <span class="label">Manajemen Venue</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('admin.media-check*') ? 'active' : '' }}"
                   href="{{ route('admin.media-check') }}">
                    <span class="menu-icon"><i class="fa-solid fa-cloud"></i></span>
                    <span class="label">Cek Cloudinary</span>
                </a>
            @endif
                @if($isAdmin)
    <a class="sidebar-link {{ request()->routeIs('admin.bookings*') ? 'active' : '' }}"
       href="{{ route('admin.bookings') }}">
        <span class="menu-icon">
            <i class="fa-solid fa-calendar-check"></i>
        </span>
        <span class="label">Manajemen Booking</span>
        @if(($pendingBookingCount ?? 0) > 0)
            <span class="menu-badge">{{ $pendingBookingCount }}</span>
        @endif
    </a>
@endif

            <a class="sidebar-link {{ request()->routeIs('admin.reviews*') ? 'active' : '' }}"
               href="{{ route('admin.reviews') }}">
                <span class="menu-icon"><i class="fa-regular fa-message"></i></span>
                <span class="label">Review Komentar</span>

                @if($pendingReviewCount > 0)
                    <span class="menu-badge">{{ $pendingReviewCount }}</span>
                @endif
            </a>

            <a class="sidebar-link {{ request()->routeIs('admin.rewards*') ? 'active' : '' }}"
               href="{{ route('admin.rewards') }}">
                <span class="menu-icon"><i class="fa-solid fa-gift"></i></span>
                <span class="label">Poin & Voucher</span>
            </a>

            <a class="sidebar-link {{ request()->routeIs('admin.promos*') ? 'active' : '' }}"
               href="{{ route('admin.promos.index') }}">
                <span class="menu-icon"><i class="fa-solid fa-tags"></i></span>
                <span class="label">Manajemen Promo</span>
            </a>

            <a class="sidebar-link {{ request()->routeIs('admin.payments*') ? 'active' : '' }}"
               href="{{ route('admin.payments') }}">
                <span class="menu-icon"><i class="fa-solid fa-wallet"></i></span>
                <span class="label">Pembayaran</span>

                @if($pendingPaymentCount > 0)
                    <span class="menu-badge">{{ $pendingPaymentCount }}</span>
                @endif
            </a>

            <a class="sidebar-link {{ request()->routeIs('admin.reports*') ? 'active' : '' }}"
               href="{{ route('admin.reports') }}">
                <span class="menu-icon"><i class="fa-regular fa-file-lines"></i></span>
                <span class="label">Export Laporan</span>
            </a>

            @if($isAdmin)
                <a class="sidebar-link {{ request()->routeIs('admin.openmatches*') ? 'active' : '' }}"
                   href="{{ route('admin.openmatches') }}">
                    <span class="menu-icon"><i class="fa-solid fa-users"></i></span>
                    <span class="label">Open Match</span>
                </a>

                <a class="sidebar-link {{ request()->routeIs('admin.events.*') ? 'active' : '' }}"
                   href="{{ route('admin.events.index') }}">
                    <span class="menu-icon"><i class="fa-solid fa-calendar-days"></i></span>
                    <span class="label">Manajemen Event</span>
                </a>
            @endif



            @if($isSuperAdmin)
                <a class="sidebar-link {{ request()->routeIs('admin.chatbot.*') ? 'active' : '' }}"
                   href="{{ route('admin.chatbot.edit') }}">
                    <span class="menu-icon"><i class="fa-solid fa-robot"></i></span>
                    <span class="label">Pengaturan Chatbot AI</span>
                </a>
            @endif

            <a class="sidebar-link {{ request()->routeIs('admin.profile*') ? 'active' : '' }}"
               href="{{ route('admin.profile') }}">
                <span class="menu-icon"><i class="fa-regular fa-id-card"></i></span>
                <span class="label">Profil</span>
            </a>

                        <a class="sidebar-link logout {{ request()->routeIs('admin.logout') ? 'active' : '' }}"
               href="{{ route('admin.logout') }}"
               data-logout-trigger="1">
                <span class="menu-icon"><i class="fa-solid fa-arrow-right-from-bracket"></i></span>
                <span class="label">Keluar</span>
            </a>
        </nav>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <main class="main-panel">
        <header class="topbar">
            <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Buka menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="topbar-spacer" style="flex:1;"></div>

            <div class="topbar-right">
                <div class="notification-wrap">
                    <button
                        class="topbar-chip bell-chip anim-click"
                        type="button"
                        aria-label="Notifikasi"
                        data-notification-toggle
                    >
                        <i class="fa-regular fa-bell"></i>

                        @if($totalNotificationCount > 0)
                            <span class="notif-badge">{{ $totalNotificationCount }}</span>
                        @endif
                    </button>

                    <div class="notification-panel" id="notificationPanel">
                        <div class="notification-title" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
                            <span>Notifikasi</span>
                            <a href="{{ route('admin.notifications') }}" style="font-size:11px;color:#187044;font-weight:700;text-decoration:none;">Lihat semua</a>
                        </div>


                        <div class="notification-list">
                            @forelse($notifications as $notification)
                                @php
                                    $notificationId = $notification['id'] ?? null;
                                    $notificationIsRead = (bool) ($notification['is_read'] ?? false);
                                    $notificationStyle = 'width:100%;text-align:left;border:none;cursor:pointer;font:inherit;'
                                        . ($notificationIsRead ? 'background:transparent;' : 'background:#f3fbf6;');
                                @endphp
                                @if($notificationId)
                                    <form method="POST" action="{{ route('admin.notifications.read', $notificationId) }}" style="margin:0;">
                                        @csrf
                                        <button type="submit" class="notification-item anim-click" style="{{ $notificationStyle }}">
                                            <div class="notification-icon">
                                                <i class="{{ $notification['icon'] ?? 'fa-regular fa-bell' }}"></i>
                                            </div>
                                            <div class="notification-copy">
                                                <strong>{{ $notification['label'] ?? 'Notifikasi' }}</strong>
                                                <span>{{ $notification['meta'] ?? '' }}</span>
                                            </div>
                                            <small style="text-align:right;">
                                                {{ $notification['time'] ?? '' }}<br>
                                                <span style="font-size:10px;font-weight:700;color:{{ $notificationIsRead ? '#8a968e' : '#187044' }};">{{ $notificationIsRead ? 'Sudah dibaca' : 'Belum dibaca' }}</span>
                                            </small>
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ $notification['url'] ?? '#' }}" class="notification-item anim-click" style="{{ $notificationStyle }}text-decoration:none;">
                                        <div class="notification-icon">
                                            <i class="{{ $notification['icon'] ?? 'fa-regular fa-bell' }}"></i>
                                        </div>
                                        <div class="notification-copy">
                                            <strong>{{ $notification['label'] ?? 'Notifikasi' }}</strong>
                                            <span>{{ $notification['meta'] ?? '' }}</span>
                                        </div>
                                        <small>{{ $notification['time'] ?? '' }}</small>
                                    </a>
                                @endif
                            @empty
                                <div class="notification-empty">
                                    Belum ada notifikasi.
                                </div>
                            @endforelse
                        </div>
                        <div style="padding:10px 14px;border-top:1px solid #edf2ee;text-align:center;">
                            <a href="{{ route('admin.notifications') }}" style="font-size:12px;color:#187044;font-weight:700;text-decoration:none;">Buka halaman notifikasi</a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('admin.profile') }}" class="topbar-profile anim-click">
                    <div class="avatar avatar-photo">
                        @if($adminUser?->profile_photo_url)
                            <img
                                src="{{ $adminUser->profile_photo_url }}"
                                alt="{{ $adminUser->name ?? 'Admin' }}"
                            >
                        @elseif($adminUser?->profile_photo)
                            <img
                                src="{{ str_starts_with($adminUser->profile_photo, 'profiles/') ? asset('storage/'.$adminUser->profile_photo) : asset($adminUser->profile_photo) }}"
                                alt="{{ $adminUser->name ?? 'Admin' }}"
                            >
                        @else
                            <i class="fa-solid fa-user"></i>
                        @endif
                    </div>

                    <div class="user-meta">
                        <strong>{{ $adminUser?->name ?? 'Admin' }}</strong>
                        {{ $adminUser?->email ?? 'Belum login' }}
                    </div>
                </a>
            </div>
        </header>

        <section class="content">
            <div class="page-head">
                <div class="page-title-wrap">
                    <h1 class="page-title">{{ $heading ?? 'Dashboard' }}</h1>
                </div>
            </div>

            @if(session('success'))
                <div class="flash flash-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="flash flash-error">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="flash flash-error">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </section>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll(
        '.anim-click, .btn-ui, .sidebar-link, .court-card, .panel-card, ' +
        '.stat-card, .reward-card, .review-card, .data-table tbody tr'
    ).forEach(function (el) {
        el.addEventListener('click', function () {
            el.classList.remove('clicked');
            void el.offsetWidth;
            el.classList.add('clicked');
        });
    });

    const sidebar = document.querySelector('.sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    function closeSidebar() { document.body.classList.remove('sidebar-open'); }
    if (sidebarToggle) sidebarToggle.addEventListener('click', function (e) { e.preventDefault(); document.body.classList.toggle('sidebar-open'); });
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

    if (sidebar) {
        const sidebarScrollKey = 'adminSidebarScrollTop';
        const savedSidebarScroll = sessionStorage.getItem(sidebarScrollKey);
        if (savedSidebarScroll !== null) {
            sidebar.scrollTop = parseInt(savedSidebarScroll, 10) || 0;
        }

        let sidebarScrollTimer;
        sidebar.addEventListener('scroll', function () {
            clearTimeout(sidebarScrollTimer);
            sidebarScrollTimer = setTimeout(function () {
                sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
            }, 80);
        }, { passive: true });

        sidebar.querySelectorAll('a.sidebar-link').forEach(function (a) {
            a.addEventListener('click', function () {
                sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
                if (window.innerWidth <= 992) closeSidebar();
            });
        });

        window.addEventListener('beforeunload', function () {
            sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
        });
    }

    window.addEventListener('resize', function () { if (window.innerWidth > 992) closeSidebar(); });

    const notificationWrap = document.querySelector('.notification-wrap');
    const notificationToggle = document.querySelector('[data-notification-toggle]');
    const notificationPanel = document.getElementById('notificationPanel');

    if (notificationToggle && notificationPanel && notificationWrap) {
        notificationToggle.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            notificationWrap.classList.toggle('is-open');
        });

        notificationPanel.addEventListener('click', function (event) {
            event.stopPropagation();
        });

        notificationPanel.addEventListener('wheel', function (event) {
            event.stopPropagation();
        }, { passive: true });

        document.addEventListener('click', function () {
            notificationWrap.classList.remove('is-open');
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                notificationWrap.classList.remove('is-open');
            }
        });
    }

    document.querySelectorAll('input[type="file"]').forEach(function (input) {
        input.addEventListener('change', function () {
            const previewId = this.dataset.preview;

            if (!previewId || !this.files || !this.files[0]) {
                return;
            }

            const preview = document.getElementById(previewId);

            if (preview) {
                if (preview.dataset.objectUrl) {
                    URL.revokeObjectURL(preview.dataset.objectUrl);
                }

                const objectUrl = URL.createObjectURL(this.files[0]);
                preview.src = objectUrl;
                preview.dataset.objectUrl = objectUrl;
                preview.style.display = 'block';
                const placeholder = document.getElementById(previewId + '-placeholder') || document.getElementById('reward-preview-placeholder');
                if (placeholder) {
                    placeholder.style.display = 'none';
                }
                preview.closest('.preview-shell')?.classList.add('has-image');
            }
        });
    });

    // Search feature removed by request.

    // Realtime Notifications Polling (setiap 6 detik)
    let currentNotifCount = {{ (int) $totalNotificationCount }};
    const notifToggleBtn = document.querySelector('[data-notification-toggle]');
    const notifPanelList = document.querySelector('.notification-list');

    function pollAdminNotifications() {
        fetch('{{ route('admin.api.notifications') }}', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function (data) {
            const newCount = Number(data.totalCount || 0);

            // Jika jumlah notifikasi bertambah, aktifkan efek lonceng bergetar
            if (newCount > currentNotifCount && notifToggleBtn) {
                notifToggleBtn.classList.remove('bell-shake');
                void notifToggleBtn.offsetWidth;
                notifToggleBtn.classList.add('bell-shake');
            }

            // Update badge notifikasi
            let badge = notifToggleBtn ? notifToggleBtn.querySelector('.notif-badge') : null;
            if (newCount > 0) {
                if (!badge && notifToggleBtn) {
                    badge = document.createElement('span');
                    badge.className = 'notif-badge';
                    notifToggleBtn.appendChild(badge);
                }
                if (badge) {
                    badge.textContent = newCount;
                    if (newCount > currentNotifCount) {
                        badge.classList.add('badge-bounce');
                        setTimeout(() => badge.classList.remove('badge-bounce'), 400);
                    }
                }
            } else if (badge) {
                badge.remove();
            }

            // Perbarui ringkasan tindakan tanpa mengubah status baca notifikasi.
            if (Array.isArray(data.summary)) {
                data.summary.forEach(function (item) {
                    const target = document.querySelector('[data-summary-count="' + String(item.key || '').replace(/"/g, '') + '"]');
                    if (target) target.textContent = String(item.count ?? 0);
                });
            }

            // Perbarui list notifikasi (sumber data sama dengan halaman notifikasi).
            if (notifPanelList && Array.isArray(data.notifications)) {
                if (data.notifications.length === 0) {
                    notifPanelList.innerHTML = '<div class="notification-empty">Belum ada notifikasi.</div>';
                } else {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    let html = '';
                    data.notifications.forEach(function (n) {
                        const icon = esc(n.icon || 'fa-regular fa-bell');
                        const label = esc(n.label || 'Notifikasi');
                        const meta = esc(n.meta || '');
                        const time = esc(n.time || '');
                        const readState = n.is_read ? 'Sudah dibaca' : 'Belum dibaca';
                        const readColor = n.is_read ? '#8a968e' : '#187044';
                        const bg = n.is_read ? 'transparent' : '#f3fbf6';
                        if (n.id) {
                            const readUrl = '{{ url('/admin/notifikasi') }}/' + encodeURIComponent(n.id) + '/read';
                            html += '<form method="POST" action="' + readUrl + '" style="margin:0;">' +
                                '<input type="hidden" name="_token" value="' + esc(csrf) + '">' +
                                '<button type="submit" class="notification-item anim-click" style="width:100%;text-align:left;background:' + bg + ';border:none;cursor:pointer;font:inherit;">' +
                                '<div class="notification-icon"><i class="' + icon + '"></i></div>' +
                                '<div class="notification-copy"><strong>' + label + '</strong><span>' + meta + '</span></div>' +
                                '<small style="text-align:right;">' + time + '<br><span style="font-size:10px;font-weight:700;color:' + readColor + ';">' + readState + '</span></small></button></form>';
                        } else {
                            html += '<a href="' + esc(n.url || '#') + '" class="notification-item anim-click">' +
                                '<div class="notification-icon"><i class="' + icon + '"></i></div>' +
                                '<div class="notification-copy"><strong>' + label + '</strong><span>' + meta + '</span></div>' +
                                '<small>' + time + '</small></a>';
                        }
                    });
                    notifPanelList.innerHTML = html || '<div class="notification-empty">Belum ada notifikasi.</div>';
                }
            }

            currentNotifCount = newCount;
        })
        .catch(function (err) {
            // Silently fail on connection drop
        });
    }

    setInterval(pollAdminNotifications, 6000);

    document.querySelectorAll('[data-slider]').forEach(function (slider) {
        const slides = Array.from(slider.querySelectorAll('.slide-photo'));
        const current = slider.querySelector('[data-slide-current]');
        let index = 0;

        function show(next) {
            if (!slides.length) return;

            index = (next + slides.length) % slides.length;

            slides.forEach(function (slide, i) {
                slide.classList.toggle('active', i === index);
            });

            if (current) {
                current.textContent = index + 1;
            }
        }

        slider.querySelector('[data-slide-prev]')
            ?.addEventListener('click', function () {
                show(index - 1);
            });

        slider.querySelector('[data-slide-next]')
            ?.addEventListener('click', function () {
                show(index + 1);
            });
    });

    const notifList = document.querySelector('.notification-list');

    if (notifList) {
        notifList.addEventListener('wheel', function (event) {
            const atTop = notifList.scrollTop === 0;
            const atBottom =
                notifList.scrollTop + notifList.clientHeight >=
                notifList.scrollHeight - 1;

            if (
                (event.deltaY < 0 && !atTop) ||
                (event.deltaY > 0 && !atBottom)
            ) {
                event.stopPropagation();
            }
        }, { passive: true });
    }
});
</script>

@stack('scripts')
@include('layouts.partials.confirm-modal')
@include('layouts.partials.logout-confirm-modal')
</body>
</html>