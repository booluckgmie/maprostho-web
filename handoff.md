# Handoff: maprostho.com.my web migration to GitHub-managed

Last updated: 2026-12-06. Append to this file after every step.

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
