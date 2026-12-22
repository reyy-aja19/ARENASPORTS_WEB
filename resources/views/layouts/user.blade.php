<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? 'ARENASPORTS' }} - ARENASPORTS</title>

    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preload" href="{{ asset('user-ui.css') }}" as="style">
    <link rel="stylesheet" href="{{ asset('user-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('arena-reference.css') }}?v={{ @filemtime(public_path('arena-reference.css')) }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        @keyframes userBellShake {
            0%, 100% { transform: rotate(0); }
            20%, 60% { transform: rotate(-15deg); }
            40%, 80% { transform: rotate(15deg); }
        }
        .u-bell-shake i {
            animation: userBellShake 0.6s ease;
            color: #178653 !important;
        }
        .u-badge-bounce {
            transform: scale(1.3);
            transition: transform 0.3s ease;
        }
    </style>
</head>

<body class="user-body">

<header class="u-top">

    <a class="u-brand"
       href="{{ (session('admin_logged_in') && session('admin_role') === 'user') ? route('user.home') : route('welcome') }}">

        <span class="u-logo">
            <i class="fa-solid fa-futbol"></i>
        </span>

        <span>
            ARENA<span class="u-green">SPORTS</span>
            <small>Find your game</small>
        </span>
    </a>

    @php
        $homeRoute = ($user ?? false) ? 'user.home' : 'welcome';
    @endphp

    <nav class="u-nav{{ ($user ?? false) ? ' u-nav-authenticated' : '' }}">

        <a class="{{ request()->routeIs($homeRoute) ? 'active' : '' }}"
           href="{{ route($homeRoute) }}">
            {{ __('Beranda') }}
        </a>

        <a class="{{ request()->routeIs('user.venues*') ? 'active' : '' }}"
           href="{{ route('user.venues') }}">
            {{ __('Cari Venue') }}
        </a>

        <a class="{{ request()->routeIs('user.courts*', 'courts.detail') ? 'active' : '' }}"
           href="{{ route('user.courts') }}">
            {{ __('Cari Lapangan') }}
        </a>

        <a class="{{ request()->routeIs('user.openmatches*') ? 'active' : '' }}"
           href="{{ route('user.openmatches') }}">
            {{ __('Open Match & Event') }}
        </a>

        @if($user ?? false)

            <a class="{{ request()->routeIs('user.bookings*') ? 'active' : '' }}"
               href="{{ route('user.bookings') }}">
                {{ __('Booking Saya') }}
            </a>

            <a class="{{ request()->routeIs('user.rewards*') ? 'active' : '' }}"
               href="{{ route('user.rewards') }}">
                {{ __('Tukar Poin') }}
            </a>

        @endif

    </nav>

    @if($user ?? false)

        <div class="u-user">

            {{-- NOTIFIKASI --}}
            <div class="u-notif-wrap">

                <button class="u-notif-button"
                        type="button"
                        id="uNotifToggle"
                        aria-label="Notifikasi">

                    <i class="fa-regular fa-bell"></i>

                    @if($user->unreadNotifications()->count())
                        <span class="u-notif-badge">
                            {{ $user->unreadNotifications()->count() }}
                        </span>
                    @endif

                </button>

                <div class="u-notif-menu" id="uNotifMenu" hidden>

                    <div class="u-notif-head">
                        <strong>{{ __('Notifikasi') }}</strong>
                        <a href="{{ route('user.notifications') }}">{{ __('Lihat semua') }}</a>
                    </div>

                    <div id="uNotifItemsContainer">
                        @forelse($user->notifications()->latest()->take(5)->get() as $notification)

                            <form method="POST"
                                  action="{{ route('user.notifications.read', $notification->id) }}"
                                  class="u-notif-item {{ $notification->read_at ? '' : 'unread' }}">

                                @csrf

                                <button type="submit">

                                    <strong>
                                        {{ $notification->data['title'] ?? 'Notifikasi ArenaSports' }}
                                    </strong>

                                    <span>
                                        {{ $notification->data['message'] ?? '' }}
                                    </span>

                                    <small>
                                        {{ $notification->created_at?->diffForHumans() }}
                                    </small>

                                </button>

                            </form>

                        @empty

                            <div class="u-notif-empty">
                                {{ __('Belum ada notifikasi.') }}
                            </div>

                        @endforelse
                    </div>

                    <div class="u-notif-menu-actions" style="display:flex;gap:8px;padding:10px 12px;border-top:1px solid #edf1ed;">
                        <form id="uNotifReadAllForm" method="POST" action="{{ route('user.notifications.read-all') }}" style="flex:1;">
                            @csrf
                            <button class="u-notif-all" type="submit" style="width:100%;" {{ $user->unreadNotifications()->exists() ? '' : 'disabled' }}>
                                <i class="fa-solid fa-check-double"></i> {{ __('Tandai sudah dibaca') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('user.notifications.clear') }}"
                              data-confirm="{{ __('Hapus seluruh notifikasi akun ini? Tindakan ini tidak dapat dibatalkan.') }}" data-confirm-title="Hapus Semua Notifikasi" data-confirm-variant="danger" data-confirm-button="Ya, Hapus Semua">
                            @csrf
                            @method('DELETE')
                            <button class="u-notif-all" type="submit" style="color:#b42318;" {{ $user->notifications()->exists() ? '' : 'disabled' }}>
                                <i class="fa-regular fa-trash-can"></i> {{ __('Hapus') }}
                            </button>
                        </form>
                    </div>

                </div>

            </div>

            {{-- PROFIL --}}
            <a class="u-profile-link" href="{{ route('user.profile') }}">

                <span class="u-profile-name">
                    {{ $user->name }}
                </span>

                <span class="u-avatar" title="Profil">

                    @if($user->profile_photo_url)
                        <img
                            src="{{ $user->profile_photo_url }}"
                            alt="Foto profil"
                            onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex'">
                        <i class="fa-solid fa-user" style="display:none"></i>
                    @else
                        <i class="fa-solid fa-user"></i>
                    @endif

                </span>

            </a>

        </div>

    @else

        <div class="u-guest-actions">
            <a href="{{ route('login') }}">{{ __('Masuk') }}</a>
            <a class="u-btn small" href="{{ route('register') }}">
                {{ __('Daftar') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

    @endif

</header>


{{-- KONTEN UTAMA --}}
<main class="u-main">

    @if(!View::hasSection('suppress_layout_alerts'))
        <x-flash-alerts />
    @endif

    @yield('content')

</main>


{{-- CHATBOT --}}
{{-- CHATBOT ARENA ASSISTANT --}}
<style>
.u-chat-cards{display:grid;gap:8px;margin-top:8px}
.u-chat-card{display:flex;gap:10px;align-items:center;padding:8px;border:1px solid #e5ece8;border-radius:12px;background:#fff;text-decoration:none;color:inherit}
.u-chat-card-img{width:64px;height:64px;object-fit:cover;border-radius:10px;flex:0 0 64px;background:#eef4f1}
.u-chat-card-meta{display:flex;flex-direction:column;gap:2px;min-width:0}
.u-chat-card-meta strong{font-size:12px;line-height:1.35;color:#173f2d}
.u-chat-card-meta span{font-size:11px;color:#5b6d64;line-height:1.35}
.u-chat-card-meta small{font-size:10px;color:#7b8a83;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
</style>
<div class="u-chat" id="uChat">

    <button class="u-chat-toggle" id="uChatToggle" type="button" aria-label="Buka Arena Assistant" title="Arena Assistant">
        <i class="fa-solid fa-robot" aria-hidden="true"></i>
    </button>

    <section class="u-chat-panel" id="uChatPanel" hidden>

        {{-- HEADER --}}
        <div class="u-chat-head">

            <div class="u-chat-profile">
                <div class="u-chat-avatar">
                    <i class="fa-solid fa-robot"></i>
                </div>

                <div>
                    <strong>Arena Assistant</strong>
                    <small>
                        <span class="u-online-dot"></span>
                        Siap membantu kamu
                    </small>
                </div>
            </div>

            <button type="button" id="uChatClose" aria-label="Tutup chatbot">
                <i class="fa-solid fa-xmark"></i>
            </button>

        </div>

        {{-- AREA CHAT --}}
        <div class="u-chat-body" id="uChatBody">

            <div class="u-chat-date">
                <span>Hari ini</span>
            </div>

            <div class="u-chat-message bot">
                <div class="u-chat-avatar small">
                    <i class="fa-solid fa-robot"></i>
                </div>

                <div class="u-chat-message-content">
                    <div class="u-chat-bubble">
                        Hai {{ trim((string) (($user->name ?? null) ?: 'Sobat Arena')) }}! Selamat datang di ArenaSports.

                        Saya Arena Assistant. Saya siap membantu menjawab pertanyaan seputar booking lapangan, pembayaran, promo, venue, poin, dan open match.

                        Ada yang bisa saya bantu?
                    </div>

                    <small class="u-chat-time">Sekarang</small>
                </div>
            </div>

            {{-- PILIHAN PERTANYAAN --}}
            <div class="u-chat-suggestions">

                <button type="button" data-faq="promo">
                    <i class="fa-solid fa-tags"></i>
                    Promo
                </button>

                <button type="button" data-faq="cheapest">
                    <i class="fa-solid fa-arrow-trend-down"></i>
                    Lapangan termurah
                </button>

                <button type="button" data-faq="open">
                    <i class="fa-solid fa-door-open"></i>
                    Buka sekarang
                </button>

                <button type="button" data-faq="nearest">
                    <i class="fa-solid fa-location-dot"></i>
                    Venue terdekat
                </button>

                <button type="button" data-faq="booking">
                    <i class="fa-solid fa-calendar-check"></i>
                    Cara booking
                </button>

                <button type="button" data-faq="payment">
                    <i class="fa-solid fa-wallet"></i>
                    Pembayaran
                </button>

                <button type="button" data-faq="points">
                    <i class="fa-solid fa-coins"></i>
                    Tukar poin
                </button>

                <button type="button" data-faq="match">
                    <i class="fa-solid fa-users"></i>
                    Open match
                </button>

            </div>

        </div>

        {{-- INPUT PESAN --}}
        <form class="u-chat-form" id="uChatForm">

            <input
                type="text"
                id="uChatInput"
                placeholder="Tulis pesan kamu..."
                autocomplete="off"
                maxlength="500"
                required
            >

            <button type="submit" id="uChatSend" aria-label="Kirim pesan">
                <i class="fa-solid fa-paper-plane"></i>
            </button>

        </form>

        <div class="u-chat-footer">
            ArenaSports Assistant - Bantuan otomatis
        </div>

    </section>

</div>





{{-- SCRIPT NOTIFIKASI REALTIME --}}
<script>
(() => {
    const button = document.getElementById('uNotifToggle');
    const menu = document.getElementById('uNotifMenu');
    const itemsContainer = document.getElementById('uNotifItemsContainer');
    const markAllWrap = document.getElementById('uNotifMarkAllWrap');

    if (!button || !menu) return;

    button.addEventListener('click', () => {
        menu.hidden = !menu.hidden;
    });

    document.addEventListener('click', e => {
        if (!e.target.closest('.u-notif-wrap')) {
            menu.hidden = true;
        }
    });

    @if($user ?? false)
    let currentUserNotifCount = {{ (int) $user->unreadNotifications()->count() }};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function pollUserNotifications() {
        fetch('{{ route('user.api.notifications') }}', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(data => {
            const count = Number(data.unreadCount || 0);

            // Jika ada notifikasi baru masuk, berikan efek visual lonceng bergetar
            if (count > currentUserNotifCount) {
                button.classList.remove('u-bell-shake');
                void button.offsetWidth;
                button.classList.add('u-bell-shake');
            }

            // Perbarui badge
            let badge = button.querySelector('.u-notif-badge');
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'u-notif-badge';
                    button.appendChild(badge);
                }
                badge.textContent = count;
                if (count > currentUserNotifCount) {
                    badge.classList.add('u-badge-bounce');
                    setTimeout(() => badge.classList.remove('u-badge-bounce'), 400);
                }
                if (markAllWrap) markAllWrap.style.display = '';
            } else {
                if (badge) badge.remove();
                if (markAllWrap) markAllWrap.style.display = 'none';
            }

            // Perbarui daftar dropdown items
            if (itemsContainer && Array.isArray(data.notifications)) {
                if (data.notifications.length === 0) {
                    itemsContainer.innerHTML = '<div class="u-notif-empty">Belum ada notifikasi.</div>';
                } else {
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    let html = '';
                    data.notifications.forEach(n => {
                        const unreadClass = n.is_read ? '' : 'unread';
                        html += `
                        <form method="POST" action="${esc(n.read_url)}" class="u-notif-item ${unreadClass}">
                            <input type="hidden" name="_token" value="${esc(csrfToken)}">
                            <button type="submit">
                                <strong>${esc(n.title || 'Notifikasi ArenaSports')}</strong>
                                <span>${esc(n.message || '')}</span>
                                <small>${esc(n.time || '')}</small>
                            </button>
                        </form>`;
                    });
                    itemsContainer.innerHTML = html;
                }
            }

            currentUserNotifCount = count;
        })
        .catch(err => {
            // Silently fail on connection drop
        });
    }

    // Polling setiap 6 detik
    setInterval(pollUserNotifications, 6000);
    @endif
})();
</script>


{{-- SCRIPT CHATBOT --}}
<script>
(function () {
    const toggle = document.getElementById('uChatToggle');
    const panel = document.getElementById('uChatPanel');
    const close = document.getElementById('uChatClose');
    const body = document.getElementById('uChatBody');
    const form = document.getElementById('uChatForm');
    const input = document.getElementById('uChatInput');
    if (!toggle || !panel || !form || !input || !body) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const replyUrl = @json(route('chatbot.reply'));
    let busy = false;
    let userCoords = {
        lat: @json(is_numeric(session('user_lat')) ? (float) session('user_lat') : null),
        lng: @json(is_numeric(session('user_lng')) ? (float) session('user_lng') : null)
    };
    let locationAttempted = userCoords.lat != null && userCoords.lng != null;

    function requestLocation() {
        if (locationAttempted) return Promise.resolve(userCoords);
        locationAttempted = true;
        return new Promise(function (resolve) {
            if (!navigator.geolocation) return resolve(null);
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    userCoords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                    resolve(userCoords);
                },
                function () { resolve(null); },
                { enableHighAccuracy: false, timeout: 5000, maximumAge: 300000 }
            );
        });
    }

    toggle.addEventListener('click', function () {
        panel.hidden = !panel.hidden;
        if (!panel.hidden) { input.focus(); body.scrollTop = body.scrollHeight; }
    });
    close.addEventListener('click', function () { panel.hidden = true; });

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[m];
        });
    }
    function formatBotText(text) {
        const cleaned = String(text || '').replace(/\*{3,}/g, '').replace(/\*\*(.*?)\*\*/g, '$1').replace(/__(.*?)__/g, '$1').trim();
        return escapeHtml(cleaned).replace(/\n/g, '<br>');
    }
    function addMessage(message, type, cards) {
        const wrapper = document.createElement('div');
        wrapper.className = 'u-chat-message ' + type;
        if (type === 'bot') {
            const avatar = document.createElement('div');
            avatar.className = 'u-chat-avatar small';
            avatar.innerHTML = '<i class="fa-solid fa-robot"></i>';
            wrapper.appendChild(avatar);
        }
        const content = document.createElement('div');
        content.className = 'u-chat-message-content';
        const bubble = document.createElement('div');
        bubble.className = 'u-chat-bubble';
        if (type === 'bot') {
            bubble.innerHTML = formatBotText(message);
        } else {
            bubble.textContent = String(message ?? '');
        }
        content.appendChild(bubble);

        if (type === 'bot' && Array.isArray(cards) && cards.length) {
            const cardsWrap = document.createElement('div');
            cardsWrap.className = 'u-chat-cards';
            cards.slice(0, 4).forEach(function (card) {
                const a = document.createElement('a');
                a.className = 'u-chat-card';
                a.href = card.url || '#';
                if (card.image) {
                    const img = document.createElement('img');
                    img.src = card.image;
                    img.alt = card.title || 'Gambar';
                    img.loading = 'lazy';
                    img.className = 'u-chat-card-img';
                    img.onerror = function () { this.remove(); };
                    a.appendChild(img);
                }
                const meta = document.createElement('div');
                meta.className = 'u-chat-card-meta';
                meta.innerHTML = '<strong>' + escapeHtml(card.title || '') + '</strong>' +
                    '<span>' + escapeHtml(card.subtitle || '') + '</span>' +
                    (card.meta ? '<small>' + escapeHtml(card.meta) + '</small>' : '');
                a.appendChild(meta);
                cardsWrap.appendChild(a);
            });
            content.appendChild(cardsWrap);
        }

        const time = document.createElement('small');
        time.className = 'u-chat-time';
        time.textContent = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        content.appendChild(time);
        wrapper.appendChild(content);
        body.appendChild(wrapper);
        body.scrollTop = body.scrollHeight;
    }

    function showTyping() {
        const typing = document.createElement('div');
        typing.className = 'u-chat-message bot';
        typing.id = 'uChatTyping';
        typing.innerHTML = '<div class="u-chat-avatar small"><i class="fa-solid fa-robot"></i></div><div class="u-chat-message-content"><div class="u-chat-bubble u-typing"><span></span><span></span><span></span></div></div>';
        body.appendChild(typing);
        body.scrollTop = body.scrollHeight;
    }
    function removeTyping() { document.getElementById('uChatTyping')?.remove(); }

    async function sendMessage(message) {
        message = (message || '').trim();
        if (!message || busy) return;
        busy = true;
        addMessage(message, 'user');
        input.value = '';
        input.disabled = true;
        showTyping();
        try {
            await requestLocation();
            const payload = { message: message };
            if (typeof userCoords.lat === 'number' && typeof userCoords.lng === 'number') {
                payload.latitude = userCoords.lat;
                payload.longitude = userCoords.lng;
            }
            const res = await fetch(replyUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json().catch(() => ({}));
            removeTyping();
            if (!res.ok) {
                addMessage(data.message || data.reply || 'Maaf, asisten AI sedang tidak bisa merespons. Coba lagi.', 'bot', data.cards || data.courts || []);
            } else {
                addMessage(data.reply || 'Maaf, saya belum bisa menjawab itu.', 'bot', data.cards || data.courts || []);
            }
        } catch (e) {
            removeTyping();
            addMessage('Maaf, koneksi ke asisten AI gagal. Periksa jaringan lalu coba lagi.', 'bot');
        } finally {
            busy = false;
            input.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendMessage(input.value);
    });

    body.querySelectorAll('[data-faq]').forEach(function (button) {
        button.addEventListener('click', function () {
            const questions = {
                booking: 'Bagaimana cara booking lapangan?',
                payment: 'Bagaimana cara melakukan pembayaran?',
                points: 'Bagaimana cara menukar poin?',
                match: 'Apa itu open match dan cara ikutnya?',
                promo: 'Promo apa aja yang aktif sekarang?',
                cheapest: 'Lapangan apa yang termurah?',
                open: 'Venue apa saja yang buka sekarang?',
                nearest: 'Venue apa yang terdekat dari lokasiku?'
            };
            sendMessage(questions[this.dataset.faq] || this.textContent.trim());
        });
    });
})();
</script>
{{-- SCRIPT SLIDER GALERI --}}
<script>
(function () {

    document.querySelectorAll('[data-user-slider]').forEach(function (slider) {

        const slides = Array.from(
            slider.querySelectorAll('.u-gallery-slide')
        );

        const current = slider.querySelector('[data-user-current]');

        const dots = Array.from(
            slider.querySelectorAll('[data-user-dot]')
        );

        let index = 0;

        if (slides.length < 2) return;

        function show(next) {

            index = (next + slides.length) % slides.length;

            slides.forEach((slide, i) => {
                slide.classList.toggle('active', i === index);
            });

            dots.forEach((dot, i) => {
                dot.classList.toggle('active', i === index);
            });

            if (current) {
                current.textContent = index + 1;
            }

        }

        slider.querySelector('[data-user-prev]')
            ?.addEventListener('click', () => show(index - 1));

        slider.querySelector('[data-user-next]')
            ?.addEventListener('click', () => show(index + 1));

        dots.forEach(dot => {
            dot.addEventListener('click', () => {
                show(Number(dot.dataset.userDot));
            });
        });

        let touchStart = 0;

        slider.addEventListener('touchstart', e => {

            touchStart = e.changedTouches[0].screenX;

        }, { passive: true });

        slider.addEventListener('touchend', e => {

            const delta =
                e.changedTouches[0].screenX - touchStart;

            if (Math.abs(delta) > 45) {
                show(index + (delta < 0 ? 1 : -1));
            }

        }, { passive: true });

    });

})();
</script>


@include('layouts.partials.site-footer')

@stack('scripts')

@include('layouts.partials.confirm-modal')
@include('layouts.partials.logout-confirm-modal')
<script src="{{ asset('nav-scroll.js') }}"></script>

</body>
</html>