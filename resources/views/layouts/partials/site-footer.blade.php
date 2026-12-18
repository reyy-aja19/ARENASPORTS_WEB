<style>
.as-site-footer{background:#064e3b;color:#dce9df;margin-top:48px;font-family:inherit}
.as-site-footer .wrap{width:min(1180px,calc(100% - 40px));margin:0 auto;padding:48px 0 24px}
.as-site-footer .grid{display:grid;grid-template-columns:1.4fr 1fr 1fr 1.2fr;gap:35px;padding-bottom:34px}
.as-site-footer .brand{font:800 20px Manrope,DM Sans,sans-serif;margin-bottom:15px;color:#fff}
.as-site-footer .brand span{color:#10b981}
.as-site-footer .desc{max-width:280px;color:#9fb3a8;font-size:12px;line-height:1.9;margin:0}
.as-site-footer .tagline{margin:8px 0 0;color:#dce9df;font-size:11px;font-weight:700;letter-spacing:.25px}
.as-site-footer h4{font:800 13px Manrope,DM Sans,sans-serif;margin:0 0 18px;color:#fff}
.as-site-footer .links{display:grid;gap:13px}
.as-site-footer .links a,.as-site-footer .contact{color:#9fb3a8;font-size:12px;text-decoration:none;line-height:1.6}
.as-site-footer .links a:hover{color:#6ee7b7}
.as-site-footer .contact{display:flex;gap:10px;margin-bottom:12px;align-items:flex-start}
.as-site-footer .contact i{width:17px;color:#10b981;margin-top:2px}
.as-site-footer .socials{display:flex;flex-wrap:wrap;gap:9px;margin-top:18px}
.as-site-footer .socials a,.as-site-footer .socials span{width:37px;height:37px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.12);border-radius:11px;color:#10b981;background:rgba(255,255,255,.035);text-decoration:none;transition:.18s ease}
.as-site-footer .socials a:hover{background:rgba(16,185,129,.14);border-color:rgba(16,185,129,.35);transform:translateY(-1px)}
.as-site-footer .bottom{border-top:1px solid rgba(255,255,255,.12);padding-top:19px;display:flex;align-items:center;justify-content:space-between;gap:15px;color:#82978c;font-size:11px}
.as-site-footer .bottom strong{color:#dce9df}
.as-site-footer .lang-switch{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.as-site-footer .lang-switch a{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;border:1px solid rgba(255,255,255,.14);color:#dce9df;text-decoration:none;font-size:11px;font-weight:700;background:rgba(255,255,255,.03)}
.as-site-footer .lang-switch a.active{background:#10b981;color:#064e3b;border-color:#10b981}
.as-site-footer .lang-switch a:hover{border-color:#10b981;color:#6ee7b7}
.as-site-footer .lang-switch a.active:hover{color:#064e3b}
@media(max-width:950px){.as-site-footer .grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:700px){.as-site-footer .wrap{width:calc(100% - 30px)}.as-site-footer .grid{grid-template-columns:1fr 1fr;gap:30px 18px}.as-site-footer .bottom{align-items:flex-start;flex-direction:column}}
@media(max-width:400px){.as-site-footer .grid{grid-template-columns:1fr}}
</style>

<footer class="as-site-footer" id="tentang">
    <div class="wrap">
        <div class="grid">
            <div>
                <div class="brand"><i class="fa-solid fa-futbol" style="color:#10b981"></i> ARENA<span>SPORTS</span></div>
                <p class="desc">{{ __('Platform digital untuk menemukan lapangan, melakukan booking, dan membangun komunitas olahraga bersama ArenaSports.') }}</p>
                <p class="tagline">Play. Book. Connect.</p>
                <div class="socials">
                    <a href="{{ route('contact.page') }}" title="Instagram" aria-label="Instagram ArenaSports"><i class="fa-brands fa-instagram"></i></a>
                    <a href="{{ route('contact.page') }}" title="TikTok" aria-label="TikTok ArenaSports"><i class="fa-brands fa-tiktok"></i></a>
                    <a href="{{ route('contact.page') }}" title="Facebook" aria-label="Facebook ArenaSports"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="{{ route('contact.page') }}" title="WhatsApp" aria-label="WhatsApp ArenaSports"><i class="fa-brands fa-whatsapp"></i></a>
                </div>
            </div>

            <div>
                <h4>{{ __('Tautan Cepat') }}</h4>
                <div class="links">
                    <a href="{{ (session('admin_logged_in') && session('admin_user_id')) ? route('user.home') : route('welcome') }}">{{ __('Beranda') }}</a>
                    <a href="{{ route('about') }}">{{ __('Tentang Kami') }}</a>
                    <a href="{{ route('user.venues') }}">{{ __('Venue Pilihan') }}</a>
                    <a href="{{ route('user.courts') }}">{{ __('Cari Lapangan') }}</a>
                </div>
            </div>

            <div>
                <h4>{{ __('Bantuan') }}</h4>
                <div class="links">
                    <a href="{{ route('user.venues') }}">{{ __('Cari Venue') }}</a>
                    <a href="{{ route('user.courts') }}">{{ __('Cari Lapangan') }}</a>
                    <a href="{{ route('user.openmatches') }}">{{ __('Open Match') }}</a>
                    <a href="{{ route('terms') }}">{{ __('Syarat & Ketentuan') }}</a>
                    <a href="{{ route('privacy') }}">{{ __('Kebijakan Privasi') }}</a>
                </div>
            </div>

            <div>
                <h4>{{ __('Hubungi Kami') }}</h4>
                <p class="desc" style="margin-bottom:14px;max-width:240px;">{{ __('Butuh bantuan booking atau kerja sama venue? Tim ArenaSports siap membantu.') }}</p>
                <a href="{{ route('contact.page') }}" style="display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;background:#10b981;color:#064e3b;text-decoration:none;font-weight:800;font-size:12px;margin-top:4px;">
                    <i class="fa-regular fa-paper-plane"></i> {{ __('Kontak') }}
                </a>
            </div>
        </div>

        <div class="bottom">
            <div>&copy; {{ date('Y') }} <strong>ArenaSports.</strong> {{ __('Seluruh hak cipta dilindungi.') }}</div>
            <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                <div class="lang-switch" aria-label="{{ __('Bahasa') }}">
                    <span style="color:#82978c;font-size:11px;font-weight:700;">{{ __('Bahasa') }}:</span>
                    <a href="{{ route('lang.switch', 'id') }}" class="{{ app()->getLocale() === 'id' ? 'active' : '' }}">ID</a>
                    <a href="{{ route('lang.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
                </div>
                <div>Find Your Game. Build Your Community.</div>
            </div>
        </div>
    </div>
</footer>
