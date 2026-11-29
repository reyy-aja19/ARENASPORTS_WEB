# Cloudflare Turnstile configuration

The site key is rendered in browser widgets; the secret key is only used by Laravel
when calling Cloudflare Siteverify. Do not copy the secret key into source control,
Blade, JavaScript, or the browser.

## Local XAMPP

1. Create a Turnstile widget in Cloudflare and allow the exact hostname used in the
   browser and returned by Siteverify (for example `localhost` or `127.0.0.1`).
   These names are distinct and are not interchangeable.
2. Set `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` in the local `.env`.
3. Set `APP_URL` to the application URL and explicitly set the required
   `TURNSTILE_HOSTNAME` to the hostname enabled for the widget. The hostname is
   matched without a port, case-insensitively; no `APP_URL` fallback is used.
4. Clear cached Laravel configuration after changing environment values:
   `php artisan config:clear`.

Cloudflare test keys may be used for local development. They must be configured
for the hostname returned by the test response. A tunnel is not required when the
Turnstile key supports the local hostname.

## Production

Use the production hostname in the Cloudflare widget, set `APP_URL` to the
production URL, and explicitly set `TURNSTILE_HOSTNAME` to that exact hostname
(without a port). The browser hostname must be allowed in Cloudflare and match the
Siteverify hostname; matching is case-insensitive, but `localhost` and
`127.0.0.1` remain distinct. Configure the site key and secret independently in
the production environment or secret manager.
After deploying environment changes, rebuild Laravel's config cache with
`php artisan config:cache`.

The backend always requires a configured secret and explicit expected hostname. It verifies
the Siteverify success flag, per-form action, hostname, and challenge timestamp;
an unavailable Cloudflare service fails closed.

## Actions

| Form | Action |
| --- | --- |
| Email login | `login` |
| Email registration | `register` |
| WhatsApp login OTP request | `phone_login_otp` |
| WhatsApp registration OTP request | `phone_register_otp` |
| WhatsApp OTP verification | `phone_otp_verify` |
| Google OAuth start | `google_oauth` |
| Password reset request | `password_reset_request` |
| New password submission | `password_reset_submit` |
| Venue application | `venue_application` |
| User booking extension request | `booking_extension_request` |
| Manual admin booking extension | `booking_extension_manual` |
