# Handoff: maprostho.com.my web migration to GitHub-managed

Last updated: 2026-12-06. Append to this file after every step.

# MORNING REPORT (written overnight 2026-12-06)

**Short version:** the new Laravel + Vue (Inertia) app exists on the local `develop` branch and runs on your PC with fake data. 63 automated tests pass. Nothing was pushed, and nothing on the cPanel server was touched overnight (the only server change, earlier, was disabling `forgotpassword.php`). No real member data was read or used. All test and demo data is synthetic.

## How to see it
1. Open a terminal in `D:\WebDev\MAP\new-setup\web` and run `composer run dev`. Open http://localhost:8000.
2. Fake data is already loaded in the local SQLite file. To reload it: `php artisan migrate:fresh --seed`. Demo data only seeds when `SEED_DEMO_DATA=true` is in `.env` (set in your local `.env`, `false` in `.env.example`). Never set it on staging or production, because it creates staff accounts with the password `password`.
3. Public site: home, about, membership, news, events, conferences, MAP CARE, contact, login, register.
4. Admin panel: http://localhost:8000/admin/login. Demo staff accounts are `super_admin@demo.test`, `admin@demo.test`, `membership_officer@demo.test`, `treasurer@demo.test`, `editor@demo.test`, all with password `password`. These exist only in the local demo seed (they are never seeded outside `local`/`testing`). The first login forces you to set up an authenticator app (2FA), by design.
5. Try the roles: the editor cannot see members; the treasurer sees masked NRIC/phone; the membership officer can reveal them, and each reveal is written to the audit log.

## What is done
- **Secure data model** (docs/data-model.md): NRIC, phone and address are encrypted in the database; NRIC has a keyed hash so duplicates and lookups work without storing it in plain text; money is stored as whole cents; payments are linked to what they pay for; the audit log is append-only in the app.
- **Admin panel** (Filament): mandatory 2FA with recovery codes, only active staff roles can enter, per-area permissions, masked personal data in lists and forms, audited reveal.
- **Member sign-in**: new accounts start `pending` until approved; consent is recorded at registration; 5 wrong passwords lock the account for 15 minutes; 12-character minimum password; same error for unknown e-mail and wrong password.
- **Billplz payments**: callback checks the signature, is safe to receive twice, rejects an amount mismatch, and the old URLs (`/auth/callback.php`, `/admin/callback.php`, `/agm2025/callback.php`) are real routes that reach the same handler. The signature is checked on the raw request body. **Caveat:** bills created on the old site before cutover are not in the new `payments` table (payments are not imported yet), so their callbacks get a 200 "unknown" and are only written to the log (`billplz.unknown_bill`). Keep the old site's callback running until all old bills are settled, or import payments first. The signature rule was checked against Billplz's own published example, and it caught a sorting mistake in my first reading of the docs. Sandbox or live is set by `.env`.
- **Public pages** ported from the old site's static text, responsive, plus 301 redirects from the old `.php` addresses. The full list is in `docs/route-parity.md`.
- **`/api/check_membership.php`** keeps its path and JSON keys (see assumptions for what changed).
- **Legacy importer** (`php artisan legacy:import`): dry run by default, add `--commit` to write. Skips and reports duplicate e-mails and NRICs without printing personal data. Safe to re-run. Accounts whose password still matches the old exposed temp password get a random password and must reset.
- **GitHub Actions**: `ci.yml` runs the tests; `deploy-staging.yml` is manual-only and does not run migrations.

## What is partial or not built yet
- No public conference registration form, no Billplz bill creation (only the callback side), no membership renewal or payment pages. The data model and admin screens for them are ready.
- No bulk e-mail or e-mail templates (needs your SMTP/Brevo decision). Forgot-password uses Laravel's own e-mail, which needs mail settings in `.env`.
- The importer covers members, qualifications, memberships, news and events. It does **not** yet import conference registrations (`map_agm`, latin1), payments, receipts or images. The two legacy DB connections are configured; the registration import is the next piece.
- No export button yet (the `export-data` permission exists); no DSAR or retention commands; receipts and uploads still need the private disk.
- No privacy notice page yet: the register form links to `/privacy`, which currently 404s. MAP must supply the wording.
- Not tested against MySQL. Tests use SQLite; run the migrations once on a MySQL instance before trusting them.
- Playwright screenshots were not taken.
- The deploy workflow is untested (it needs your secrets and the staging folder). It deletes `node_modules`, `tests` and the Vue sources before uploading (the host has an 80,000-file quota and 36,000 are already used), but it has never been run, so watch the first run.

## Assumptions I made (please confirm or correct)
1. Roles: `super_admin`, `admin`, `membership_officer`, `treasurer`, `editor`, `member`. Only membership officers can reveal NRIC/phone (plus admins). Treasurer cannot.
2. New sign-ups need manual approval before they can log in.
3. `check_membership.php` is now exact-match only (NRIC or e-mail), returns a masked NRIC, is limited to 20 requests/minute, and sends no CORS header. The old one allowed partial name/e-mail searches and returned the full NRIC. If the conference site calls it from a browser, tell me its origin. If it uses name search, we need another approach.
4. Legacy status strings are mapped as: active/approved/activated = active, suspended/deactivated/inactive = suspended, lapsed/expired = lapsed, anything else = pending. I never read real values, so check this against what the real data contains.
5. Legacy posts with a date or a category of event/events/webinar become Events; the rest become News.
6. Legacy `user.postcode` (an integer) is zero-padded to 5 digits.
7. `/gallery.php`, `/newsletter2026.php`, `/webinar_haleon.php` redirect to listing pages for now.
8. Retention, consent wording and the privacy notice version (`2026-draft`) are placeholders.
9. Staging uses PHP 8.3 and a document root pointing at the app's `public/` folder, kept outside `public_html`.
10. `check_membership.php` now returns the new status values (`active`, `pending`, `suspended`, `lapsed`) and reports "not found" for a user with no membership row. Either could break the conference site that calls it; check what it expects.
11. The legacy `roles` table is not imported, so after import there are **no staff accounts**. Create the first `super_admin` by hand (`php artisan tinker`) and then add others in the admin panel. Only a `super_admin` can grant roles or edit staff accounts.
12. NRIC and passport numbers are stored as typed (a passport like `A1234567` keeps its letters); lookups ignore dashes, spaces and case.
13. Run `php artisan legacy:import` (dry run) first: it prints a count of each raw legacy status value. Anything not mapped becomes `pending`, so check that table before using `--commit`.

## What you need to do (in this order)
1. In VS Code: review the local `develop` branch and use **Publish Branch** (the saved Git login is the wrong account, `myketapang`; switch to `booluckgmie` first). I did not push anything.
2. In cPanel: set PHP to 8.3 or higher for the staging domain (MultiPHP Manager).
3. In cPanel: create database `maprosth_app` and **three** MySQL users: app (data read/write), migrator (schema changes), legacy_ro (SELECT only on the old databases). cPanel cannot restrict per-table, so keep the roles separate.
4. In cPanel: create a staging subdomain whose document root is the app's `public/` folder, outside `public_html`.
5. In GitHub: add Actions secrets `SFTP_HOST`, `SFTP_USER`, `SFTP_PASSWORD`, `SFTP_APP_DIR`. Type the password yourself; never paste it into chat.
6. On the server `.env`: set `APP_ENV=production`, `APP_DEBUG=false`, `SEED_DEMO_DATA=false`, `APP_KEY` (`php artisan key:generate`), `PII_INDEX_KEY` (32+ random characters), the app DB credentials, mail settings and Billplz sandbox keys. **Back up BOTH `APP_KEY` and `PII_INDEX_KEY` somewhere separate from the server.** `APP_KEY` decrypts every NRIC, phone and address in the database: if it is lost or regenerated after real data is in, that data is unrecoverable. `PII_INDEX_KEY` is needed for NRIC lookups and duplicate checks. Never run `key:generate` again once real data exists. Never copy your local `.env` to the server.
7. **Decide about the exposed temp password on the LIVE site.** Old accounts may still use it. Forgot-password is disabled, but anyone who knows that password can still log in as those members. Options: force a reset for all matching accounts on live now, or accept the risk until cutover. I did not change live.
8. Housekeeping: delete the cPanel-generated SSH key (it was pasted in chat) and the local key files in `C:\Users\User\.ssh` (`maprostho`, `maprostho_rsa`, `maprostho_cpanel`). Move the raw DB dumps out of the project folder to `D:\WebDev\MAP\backups\`. Rotate DB, SMTP and Billplz credentials after cutover.
9. MAP decisions: retention periods, consent and privacy notice wording, who gets which role, and whether NRIC is truly needed for every member.

## Files worth reading first
`docs/data-model.md`, `docs/route-parity.md`, `web/app/Services/Billplz/BillplzSignature.php`, `web/app/Services/Legacy/LegacyImporter.php`, `web/tests/`.

## Goal
- Manage all web code via git/GitHub. Data (MySQL DBs, uploads) stays in cPanel.
- Site live now at `dev.maprostho.com.my`. Final home: `maprostho.com.my`.
- Plan a facelift/upgrade. Make sure everything in the existing site is transferred.

## Server facts (from cPanel)
- cPanel user: `maprosth`, home `/home2/maprosth`, shared IP `165.99.198.5`, cPanel 138.0.36
- Primary domain: `maprostho.com.my` (SSL active)
- Domains seen: maprostho.com.my, dev., aap2018., payment. (do NOT touch aap2018 / payment)
- SSL private keys also exist for `events.maprostho.com.my` (not in domain list: possibly old/removed subdomain; check)
- Disk 8.2 GB / 19.53 GB, inodes 36,345 / 80,000, DB disk 1.04 GB, 4 databases, 2 email accounts, 1 forwarder, 0 FTP accounts
- Softaculous WordPress Manager is installed. Stack NOT yet confirmed (WordPress?).
- Last cPanel login IP: 180.75.236.138 (probably user's own)

## Architecture decision
Claude <-> GitHub <-> cPanel. Claude never gets cPanel creds.
- Claude reads a LOCAL MIRROR of the site (`site-old/`) pulled over SSH/scp (read-only pull).
- Deploys go GitHub -> cPanel (GitHub Actions rsync/SSH, or cPanel Git Version Control).
- Branches: `develop` -> dev/new subdomain; `main` (protected, PR approval) -> production.
- Never commit: wp-config.php, .env, *.sql, uploads/, backups.

## Progress log
- [x] Plan agreed (option 1: pull local mirror over SSH).
- [x] SSH key generated on PC: `C:\Users\User\.ssh\maprostho` (private, NO passphrase) and `.pub`. Fingerprint SHA256:jkOesnw6pBRjKjl5YcAP24DdEYZkd6E6V/0S2HfRqHA. Comment `maprostho-pull`.
  - TODO: remove this key from cPanel after migration; optionally add passphrase.
- [x] Decision: user chose direct SSH access for Claude (full account key). Rules: read-only first, ask before any server write, backup before changes, no passwords in chat.
- [x] SSH test #1 (port 22): server reachable, host key accepted, but `Permission denied (publickey...)`. Key not yet authorized in cPanel.
- [x] ed25519 import failed in cPanel ("private key ... could not be processed"; wrong upload form / format). Switched approach.
- [x] User generated a 2048-bit RSA key IN cPanel (created 12/5/26 18:17 UTC) and pasted private key in chat. Saved locally as `C:\Users\User\.ssh\maprostho_cpanel` (no passphrase, ACL locked). Parses OK.
  - SECURITY: private key was exposed in chat. MUST delete this key in cPanel (SSH Access -> Manage -> Delete) when migration ends. Also local files maprostho, maprostho_rsa (unused).
- [x] SSH test #2 with maprostho_cpanel: Permission denied -> key not authorized yet.
- [ ] Authorize the cPanel-generated key (SSH Access -> Manage -> Authorize).
- [ ] (old) Import `.pub` into cPanel -> Security -> SSH Access -> Import Key, then Manage -> Authorize.
- [ ] Note SSH port.
- [ ] Note dev docroot path (cPanel -> Domains).
- [ ] Test: `ssh -i $env:USERPROFILE\.ssh\maprostho -p <port> maprosth@165.99.198.5 "pwd; ls"`
- [ ] Full cPanel backup + download of 4 DBs (do before anything else touches the server).
- [ ] Size check on server (du), find junk to exclude.
- [ ] Pull dev docroot to `site-old/`; export DBs to `db-dumps/` (gitignored).
- [ ] Confirm stack (wp-config.php present?). Check what primary domain serves today.
- [ ] git init, .gitignore, baseline commit, private GitHub repo, `develop` branch.
- [ ] Deploy pipeline (Actions or cPanel Git).
- [ ] New subdomain (e.g. new.maprostho.com.my) with cloned DB for facelift; noindex + password.
- [ ] Facelift build on `develop`.
- [ ] Cutover to maprostho.com.my (backup, copy DB/uploads, search-replace URLs, test, 301s).
- [ ] Post-cutover: dev -> noindex/redirect, remove SSH key, keep backup 2 weeks, Search Console.

## Notes
- User landed on SSL/TLS > Private Keys page by mistake. SSL keys are NOT needed for this task; leave them alone. Correct page: Security > SSH Access.

## Survey findings (2026-12-06, read-only via WinSCP stored session `maprosth@165.99.198.5`)
- ACCESS WORKS: WinSCP.com scripting with the stored session (password stays inside WinSCP, never in chat). Run as `WinSCP.com /log=nul /script=<file>` (do NOT use /ini=nul). SSH key approach abandoned (key never authorized). Delete cPanel-generated SSH key + local key files (`maprostho`, `maprostho_rsa`, `maprostho_cpanel` in ~/.ssh) when done.
- STACK = custom PHP (NOT WordPress). Composer (`vendor/`), many *.php pages (about, events, news, agm20xx, ecom, billplz_payment...), `admin/`, `auth/`, `includes/`, `api/`.
- Layout: all sites are SUBFOLDERS of `/home2/maprosth/public_html`: `dev`, `payment`, `aap2018`, `events`, `events2`, plus an older root-level copy of the site.
- `public_html/.htaccess` 301-redirects maprostho.com.my (and www) ROOT to https://dev.maprostho.com.my/ . So the real live site = `public_html/dev/`. Primary domain only redirects.
- Existing `.git` in `public_html/` and `public_html/dev/` (Windows-made; remotes `main`/`secondary` -> github.com/anwaruddinakmal/xx.git, a different GitHub account). Do NOT push there. Start a fresh repo under the user's own account.
- `public_html/.git.zip` is 136 MB (junk candidate).
- Home dir: `backup-12.6.2026_02-06-28_maprosth.tar.gz` = 6.17 GB (full backup made 2026-12-06 02:06; most of the 8.2 GB disk use). VERIFY complete, download copy to PC, then it can be deleted to free space. `backup-1.4.2018_...tar.gz` = 815 MB (2018 junk). Also `softaculous_backups/`.
- Review in dev: `telnet.php`, `check_gd.php`, `logs` (file), `error_log`, `archieve/`, `dev_reg_agm2025.php`.
- Security TODO: DB/API creds probably hard-coded in PHP. Move to an untracked config file before committing to GitHub.

## Step done: local copy of dev (2026-12-06)
- Pulled `/home2/maprosth/public_html/dev` -> `D:\WebDev\MAP\new-setup\site-old\` (487 files, 150 MB) via WinSCP `synchronize local`. Excluded: `.git/`, `archieve/`, *.zip, *.tar.gz, error_log, *.log. Download-only, server untouched. Helper files `_pull_dev.txt` / `_pull_dev.log` in new-setup (gitignore them). Re-sync later with the same command to refresh.
- NOT yet downloaded: `archieve/` (old archive), `public_html/.git*`, 6.2 GB backup tar.gz (user should download as safety copy), other sites (payment, aap2018, events, events2).
- Credential scan (file names only, values not read): hard-coded creds likely in `includes/config.php`, `admin/db_config.php`, `auth/db_config.php`, `agm2025/db_config.php`; payment (Billplz) keys in `billplz*.php`, `callback*.php`, `payment-utpink.php`; SMTP in `email_function.php`, `*_mail.php`; also `logs` file. These must be moved out of git (single untracked `config.local.php`, loaded by includes) and keys ROTATED once repo exists (they were in a folder that also had a Windows .git pointing at a third-party GitHub repo).
- Duplicate code: db_config.php copied 3x, billplz.php/callback.php 3x (admin, auth, agm2025) -> consolidate in facelift.
- Dirty files: `agm2025/#register*.php`, `old_*`, `*-old.php`, `dev_reg_agm2025.php`, `telnet.php` -> review/delete before baseline.

## Git status (2026-12-06)
- Local repo created at `D:\WebDev\MAP\new-setup`, branch `main`, baseline commit `2a8220b` (483 files; site/ = redacted copy). Repo-local identity: `booluckgmie` / `booluckgmie@users.noreply.github.com`. NOTE: global git identity on this PC is `myketapang` (wrong account for pushes); `gh` NOT logged in. `core.longpaths=true` needed (one image filename is very long).
- Redacted in site/: DB/SMTP/Billplz credentials, `new Billplz("...")` keys, admin username check in admin/index.php. Excluded: `*/submissions.json` (personal data), `logs`, `telnet.php`. Raw unredacted mirror stays in `site-old/` (gitignored).
- PENDING: `gh auth login` as booluckgmie, create private repo, push `main`, create `develop`.

## Feature inventory of current site (to rebuild; nothing may be lost)
Public pages: home (`index.php`, `m.index.php` mobile variant), about, contact, gallery, events + event-full, news + news-full (both from DB table `posts`), newsletter2026, requirements, map_care, icaard, be_real2020+, webinar_haleon, payment-utpink, ecom.
AGM/conference microsites: agm2021/2023/2024/2025 (+`agm2025/` registration flow, Billplz payment, callback, success, registration_list, update_participant_type), reg_agm2024, dev_reg_agm2025.
Member system (`auth/`): register, 2register, login/logout, forgot password (Brevo SMTP), Billplz membership payment + callback + success.
Admin (`admin/`): login, dashboard, member list, approve/activate/deactivate, change password, renewals (Billplz), payments list, activity (create/edit/delete news + events posts), bulk mail / renewal mail / suspended mail / send mail, roles.
API: `api/check_membership.php` (membership lookup, used by other sites? check payment.maprostho.com.my).
DB tables seen in code: `user`, `roles`, `payment`, `posts` (type news/events), `registrations`, `registrations2`, `announcements`, `news`(?), `test`. Two DB connections in includes/config.php (DB_*, DB_*_2). 4 databases exist in cPanel: map each to site/subdomain.
Integrations: Billplz (payments, callbacks), PHPMailer + cPanel SMTP + Brevo SMTP.
Static: `img/` 306 files (incl. `img/post_img/` uploads), `css/`, `.well-known/` (SSL), old `archieve/` (NOT pulled; old WordPress-era uploads at /archieve/wp-content/uploads/... still linked from includes/header.php, e.g. Constitution PDF -> must keep or relink).
Not yet inspected: DB schema/data, `payment.`/`aap2018.`/`events`/`events2` sites, how admin posts upload images, cron jobs, email accounts (2) + forwarder, password hashing method in auth/login.php.

## Framework recommendation (see chat): Laravel (PHP) + MySQL, Blade + Tailwind, Filament admin; deploy built artifact from GitHub Actions. Verify PHP version >= 8.2 in cPanel MultiPHP and whether SSH/shell is enabled (needed for artisan migrate; otherwise cron / deploy hook).

## DECISIONS (user, 2026-12-06)
- Framework: **Option B = Laravel + Vite + Inertia (Vue by default; React only if user asks) + Tailwind**. Filament for admin panel. Hosting stays cPanel shared; Vite build runs in GitHub Actions.
- Data rule: "data in DB should stay intact within DB; a lot of personal data." Code/info may be shared; DB contents may not.

## DATA PROTECTION RULES (PDPA Malaysia 2010 applies: member names, emails, phones, payment records)
1. Live DB is NEVER modified by dev work. Only additive, reviewed migrations, run after a fresh backup, in a maintenance window.
2. Claude/GitHub get SCHEMA ONLY (`mysqldump --no-data` / phpMyAdmin "Structure" export). No row data, no full dumps, no screenshots of member lists.
3. Development uses a CLONED DB (e.g. `maprosth_new`) on cPanel, or synthetic seed data locally. Never real PII on the dev PC / in git / in chat.
4. No `DROP`, `TRUNCATE`, `RENAME`, destructive `ALTER` on existing tables. New app maps to existing tables via Eloquent (`$table`, `$primaryKey`); extra columns only via new nullable columns.
5. Passwords: keep existing hashes working (rehash-on-login if legacy); never log or export them.
6. Secrets in `.env` on the server only (not in git). Rotate DB/SMTP/Billplz credentials after cutover.
7. `submissions.json`, DB dumps, backups stay out of git (already in .gitignore). Backups kept encrypted/offline.
8. Admin access: strong passwords + 2FA for admin roles in new app; HTTPS only; session cookies secure/httponly.

## GitHub (2026-12-06)
- Repo `booluckgmie/maprostho-web` published from VS Code (user's signed-in account), now PRIVATE (verified: anonymous API = 404). It was public for a few minutes after first publish. Secret values were checked: none present; but the forgot-password temp password literal was missed by redaction (see URGENT). Pushes: user presses Sync in VS Code; Claude commits locally. `gh` not logged in.

## URGENT security findings in LIVE site (found 2026-12-06)
1. `auth/forgotpassword.php`: anyone who enters a member's email gets that account's password RESET to a FIXED hard-coded value (same for everyone, no token/confirmation) -> account takeover of any member or admin. The fixed value was in the repo for minutes while it was public and is in the live code: treat as burned. Also SQL built by string interpolation (`where email='$email'`) = SQL injection risk. FIX/ MITIGATE: user to approve temporarily disabling `/auth/forgotpassword.php` on live (rename) until the new app has token-based reset.
2. SQL strings are built with variables throughout (`$link->query("... '$id'")`): assume SQL injection risk on login/admin pages. New app uses Eloquent/prepared statements.
3. Plaintext sensitive columns in `user`: `ic` (NRIC), phones, address, MDC no. Registrations: `nric_passport`. Consider app-level encryption in new app (additive, later).
4. Password hashing = `password_hash(PASSWORD_DEFAULT)` (bcrypt) -> directly compatible with Laravel; NO rehash needed.

## DATABASES (4 in cPanel; full dumps saved in db-schema/*.sql.gz = CONTAIN PERSONAL DATA, gitignored; schema-only extracts in db-schema/schema-only/, which are the only files Claude reads)
| DB | Tables | Used by |
|---|---|---|
| maprosth_vanilla_db | user, payment, posts, roles (4) | current site: members, receipts, news/events posts, admin roles (includes/config.php DB #1, admin/, auth/) |
| maprosth_map_agm | announcements, news, payments, registrations, registrations2, test (6) | AGM registration (agm2025/, DB #2). `payments.registration_id` FK -> registrations. CHARSET latin1 (not utf8mb4): keep as is, set connection charset per DB. |
| maprosth_wp537 | wpme_* (28; WooCommerce) | legacy WordPress site: unknown which folder (events/events2/payment?) |
| maprosth_wp953 | wp_* (78; BuddyPress, Formidable forms, CF7 DB submits, Action Scheduler, iThemes Security). dump is 98 MB / 3.1M lines | legacy WordPress site (probably old main site /archieve or events). Holds member/submission data. |
Key schema notes (vanilla_db): `user.id` PK, email NOT unique (add unique index later only after de-dupe check), no FKs; `roles(id,user_id)` = admin list; `posts.category` distinguishes news/events, `content` varchar(1000) limit; `payment.receipt_img` = uploaded file path; user columns: email,password,name,title,sex,organization,ad_st1,ad_st2,postcode,city,state,mtel,otel,fax,cert1/uni1/grad1,cert2/uni2/grad2,joindate,renewaldate,status,mdc_no,ic,practice,type,img.
- OPEN: identify which cPanel site/folder uses wp537 and wp953 (check wp-config.php in events/, events2/, payment/, aap2018/, archieve/ via WinSCP, read DB_NAME only).
- Raw .sql.gz files should move OUT of project folder to `D:\WebDev\MAP\backups\` (user decision).

## Next
1. Create `.gitignore` (config, logs, uploads, `_pull_dev.*`, db-dumps, *.sql, *.zip).
2. `git init` in new-setup, baseline commit of site-old content (config files templated), private GitHub repo.
3. Export the DBs (find names in config).

## Revised migration idea (custom PHP)
- Final state: `public_html/` root serves the new site; remove the 301 to dev; keep dev as staging (develop branch). payment/aap2018/events folders stay untouched.
- Deploy to root must EXCLUDE dev/ payment/ aap2018/ events/ events2/ .well-known/ and config files.
- Cutover = deploy `main`, then remove the 301 in .htaccess. Keep a rollback copy.

## Open questions
1. (ANSWERED) custom PHP, not WordPress.
2. What does maprostho.com.my serve today?
3. Does SSH Access work (shell enabled) on this plan?

## Data model (2026-12-06)
- Secure data model designed: see `docs/data-model.md` (new DB `maprosth_app`, encrypted PII + NRIC blind index, roles/permissions, payments/receipts split, conferences normalised, audit + consent + retention, legacy importer rules). Live DBs untouched. Decisions needed from MAP are listed in section 7 of that file.

## Progress 2026-12-06 (evening)
- DONE (live server): `auth/forgotpassword.php` renamed to `forgotpassword.php.disabled` in BOTH `public_html/dev/auth/` and `public_html/auth/` (user approved). Both URLs now 404. Rollback: rename back via WinSCP. Login page link to it will 404 until new app; members needing reset must ask an admin.
- Decision: WordPress DBs (wp537, wp953) ignored for now; focus on Laravel.
- Server PHP: ea-php83/84/85 (and alt-php83/84/85) are installed; choose 8.3+ in cPanel MultiPHP for the new app's domain/folder. Local PC: PHP 8.3.37 (winget, php.ini with extensions) + Composer 2.11 in `%USERPROFILE%\bin`, Node 22.
- Branch `develop` created. Laravel app scaffolded in `web/` (official Vue starter kit: Laravel 12.75, Inertia 2, Vue 3, Tailwind 4, Pest; 27 tests pass; `npm run build` OK). Breeze was tried first and dropped (stubs incompatible with Laravel 13 skeleton, maintenance mode). `composer config platform.php 8.3.0`. Added `spatie/laravel-permission`.
- NOT in starter kit: 2FA (add laravel/fortify or equivalent), Filament admin, encrypted columns, audit log. Next build steps follow `docs/data-model.md` section 6.
- Dev commands (from `web/`): `composer install`, `npm install`, `cp .env.example .env`, `php artisan key:generate`, `php artisan migrate` (sqlite locally), `composer run dev`, `php artisan test`.
- `site/` = legacy redacted snapshot (reference only, never deployed). `web/` = new app. Keep real data out of both.

## Progress 2026-12-06 (later)
- Added draft `/privacy` page (placeholder wording, MAP must supply final).
- Added `php artisan legacy:import-registrations {year} [--table=registrations|registrations2] [--commit]` (dry-run default; creates conference `agm-{year}` inside the transaction; fee categories derived from `attendance_category`; payments only from `registrations`; `paid_at` left null; supporting-document files are NOT copied, only the path). Which year each legacy table belongs to is UNCONFIRMED: ask MAP before `--commit`.
- Added public conference registration: `/conferences/{slug}/register` (open conferences only, price from DB, member-only categories need an active login, recorded `conference` consent, duplicate NRIC per conference refused, Billplz bill created then browser sent to Billplz; if Billplz fails the registration is rolled back so the person can retry). Callback now also marks the Registration paid. Thanks page reads our DB, never the redirect query. 78 tests pass, build OK.
- Known limits: someone who abandons payment cannot re-register with the same NRIC (must contact secretariat); no confirmation e-mail yet (needs SMTP decision); not tried against real Billplz sandbox (needs keys); fee categories must be created per conference in the admin panel first.
- Register.vue had a duplicated consent checkbox: fixed.

## Dashboards, light mode, admin bypass (2026-12-06)
- Clinical-editorial public redesign done (ivory/ink, Fraunces serif, porcelain 3D crowns in the home hero). Photos are `ImagePlaceholder` until MAP supplies real ones.
- Light mode only: `useAppearance.ts` is a no-op shim, Appearance settings page removed, Filament `->darkMode(false)`.
- Stats: `app/Services/DashboardStats.php` (aggregates only, no personal data). Used by Filament widgets (`app/Filament/Widgets/*`) and by the staff block on `/dashboard` (`DashboardController::stats`), each block gated by `members.view` / `payments.view` / `registrations.view`.
- "Members" = every non-staff account. Local seed data drives the numbers until the legacy import is run with `--commit`.
- Local-only admin bypass: `APP_ENV=local` + `ADMIN_DEV_BYPASS=true`; must never be true on a server.

## Real data in the local DB (2026-12-06)
- Local DB is `web/database/map.sqlite` (set in `web/.env`; gitignored). Source dumps are converted by `web/scripts/mysql_dump_to_sqlite.py` into `legacy_vanilla.sqlite` / `legacy_agm.sqlite` (read from `db-schema/*.sql.gz`; the live server is never contacted or written).
- Imported: `legacy:import` (322 members, 168 memberships, 12 posts, 39 events; 8 skipped for bad/duplicate e-mail) and `legacy:import-registrations 2025 --commit` (33 AGM 2025 registrations, assumed year from the dates).
- Cross-dataset tracing: `php artisan members:link-registrations [--commit]` links registrations to members by e-mail, NRIC or phone via HMAC blind indexes (`nric_hash`, `mobile_hash`, `phone_hash`). Only unambiguous (single) matches are linked.
- Old inactive status (140 members) is mapped to `suspended`; confirm with MAP.
