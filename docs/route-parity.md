# Route parity matrix (legacy `site/` -> new Laravel app)

Legend: **Done** = implemented + tested. **301** = old `.php` URL redirects to the new URL (routes/web.php).
**Planned** = not built yet, needs MAP input or a later phase. **Drop** = intentionally removed (reason given).
Nothing here is live until cutover; the legacy site keeps serving until then.

## Public pages

| Legacy URL | New route | Status | Notes |
|---|---|---|---|
| `/index.php`, `/m.index.php` | `/` | Done + 301 | `m.index.php` (mobile copy) is replaced by one responsive layout |
| `/about.php` | `/about` | Done + 301 | Copy ported to `config/pages.php`; presidents' messages to be re-added by MAP |
| `/contact.php` | `/contact` | Done + 301 | Contact e-mail TBC (legacy page embeds a Google map; not carried over) |
| `/requirements.php` | `/membership` | Done + 301 | Fee table to come from DB once fee data is imported |
| `/map_care.php` | `/map-care` | Done + 301 | |
| `/icaard.php` | `/icaard` | Done + 301 | |
| `/news.php`, `/news-full.php` | `/news`, `/news/{slug}` | Done + 301 | Content from `posts` table via importer |
| `/events.php`, `/event-full.php` | `/events`, `/events/{slug}` | Done + 301 | |
| `/agm2021.php`, `/agm2023.php`, `/agm2024.php`, `/agm2025.php`, `/agm2025-old.php` | `/conferences` | Done + 301 (listing only) | Per-conference detail pages: **Planned** (needs MAP content) |
| `/gallery.php` | `/conferences` | 301 (temporary) | Gallery: **Planned** |
| `/newsletter2026.php` | `/news` | 301 (temporary) | |
| `/webinar_haleon.php` | `/events` | 301 (temporary) | |
| `/ecom.php`, `/payment-utpink.php`, `/billplz_payment.php` | none | **Planned** | Payment landing pages; need MAP to confirm which are still used |
| `/be_real2020+.php`, `/check_gd.php`, `/dev_reg_agm2025.php`, `/reg_agm2024.php` | none | **Drop** (confirm) | Test/dev/expired pages |

## Member area (`/auth/*`)

| Legacy URL | New route | Status | Notes |
|---|---|---|---|
| `/auth/login.php` | `/login` | Done + 301 | Pending/locked/reset-required accounts blocked; 5 failures = 15 min lock |
| `/auth/register.php`, `/auth/2register.php` | `/register` | Done + 301 (register) | Consent recorded; account is `pending` until approved |
| `/auth/logout.php` | `/login` | 301 | Real logout is `POST /logout` |
| `/auth/forgotpassword.php` | `/forgot-password` | Done + 301 | Replaces the disabled legacy page; uses signed, expiring tokens |
| `/auth/billplz.php`, `/auth/success.php` | none | **Planned** | Membership payment start/return (Billplz bill creation not yet built) |
| `/auth/callback.php` | `POST /auth/callback.php` | **Done (same path)** | Real route, not a redirect: a 301 drops the POST body |
| `/auth/db_config.php`, `/auth/email_function.php` | none | **Drop** | Internal includes |

## Admin (`/admin/*` legacy) -> Filament at `/admin`

| Legacy | New | Status |
|---|---|---|
| `dashboard`, `member`, `activate`, `deactivate`, `approve`, `renewal`, `activity` | Filament Users / Member profiles resources | Done (CRUD, masked PII, audited reveal); approve/renew as status edits |
| `payment`, `success` | Filament Payments resource | Done (view/edit); receipt review UI **Planned** |
| `changepass` | Filament profile + 2FA | Done (2FA enforced) |
| `bulk_mail`, `send_mail`, `renew_mail`, `suspended_mail`, `message`, `email_function` | none | **Planned** (mail jobs + templates; needs SMTP/Brevo decision) |
| `billplz`, `callback` | `POST /admin/callback.php` | **Done (same path)** for the callback; bill creation **Planned** |
| `db_config`, `header`, `footer`, `sidenav`, `index` | none | **Drop** | Internal includes / replaced by Filament |

Note: legacy `/admin/*.php` URLs under the old site will 404 after cutover; the new admin lives at `/admin` (Filament).
Staff will need a new login + authenticator app (2FA is mandatory).

## AGM 2025 registration (`/agm2025/*`)

| Legacy | New | Status |
|---|---|---|
| `register3.php`, `register4.php`, `#register*.php`, `old_register2.php` | `/conferences/{slug}/register` | **Planned** (data model + admin resource done; public form not built) |
| `registration_list*.php`, `update_participant_type.php` | Filament Registrations resource | Done |
| `callback.php`, `callback2.php` | `POST /agm2025/callback.php` | **Done (same path)** |
| `billplz.php`, `success.php`, `exhangerateUSD.php` | none | **Planned** |
| `testupload.php`, `db_config.php`, `email_function.php` | none | **Drop** |

## API

| Legacy | New | Status |
|---|---|---|
| `/api/check_membership.php` | `/api/check_membership.php` (GET/POST) | **Done, same path and JSON keys.** Behaviour changes below |

`check_membership` changes (confirm with whoever runs the conference site that calls it):
- exact NRIC or exact e-mail only (legacy also did partial name/e-mail `LIKE` matches, which let anyone enumerate members);
- `ic` in the response is masked (legacy returned the full NRIC);
- throttled to 20 requests/minute per IP; `name` lookups removed;
- legacy sent `Access-Control-Allow-Origin: *`; the new route sends no CORS header (add the conference site origin if it calls from a browser).

## Static assets

| Legacy | New | Status |
|---|---|---|
| `/img`, `/css`, `/events` | `web/public` / Vite build | **Planned** (re-upload approved images; copy from the legacy server, not from Git) |
| `/includes/uploads`, `/archieve` | private storage | **Planned**: member uploads (receipts, supporting docs) must go to the private disk, never `public/` |
| `submissions.json`, `logs/` | none | **Drop**: contained personal data; keep only in the backup |