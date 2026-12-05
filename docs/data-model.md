# Secure data model: maprostho.com.my (new app)

Status: DESIGN (2026-12-06). No live database has been changed. Source = schema of `maprosth_vanilla_db` and `maprosth_map_agm` (see `handoff.md`).

## 1. Principles
1. **Old DBs are read-only sources.** New app uses a NEW database `maprosth_app` (utf8mb4, InnoDB, strict mode). Old DBs stay intact as rollback + audit evidence.
2. **Data never leaves cPanel.** The copy (ETL) runs on the server as an artisan command with a SELECT-only DB user on the old DBs. Claude and GitHub only ever see schema and code.
3. **Least privilege.** Three MySQL users: `app` (SELECT/INSERT/UPDATE/DELETE on `maprosth_app` only; no DROP/ALTER/GRANT), `migrator` (DDL, used only during deploy), `legacy_ro` (SELECT on old DBs, only during ETL; revoke after).
4. **Encrypt what hurts if leaked** (NRIC/passport, phones, street address). **Hash what only needs matching** (NRIC lookup via blind index). Never log secrets or PII.
5. **Integrity in the DB, not just in code**: foreign keys, unique keys, NOT NULL, enums, money as integer cents, UTC timestamps.
6. **Everything important is auditable** (who changed or viewed what, when, from where).
7. **PDPA 2010 by design**: purpose + consent record, retention + purge, data export/correction on request.

## 2. Weaknesses in the current model -> fix
| Current | Problem | New |
|---|---|---|
| `user.ic`, `mtel`, `otel`, address plain text | Leak = identity theft | Encrypted columns + blind index for NRIC |
| `user.email` not unique, no FKs | Duplicate / orphan accounts | Unique email, FKs everywhere |
| `roles(user_id)` = "is admin" | No granularity | Roles + permissions (spatie/laravel-permission) |
| `payment.approved varchar`, `receipt_img` in public `img/` | Free-text state; receipts web-readable | Status enum, reviewer + timestamp, receipts on private disk |
| `user.joindate/renewaldate` varchar | Cannot query/validate | DATE columns |
| `user.postcode int` | Drops leading zero (e.g. 05150 -> 5150) | `CHAR(5)` |
| `registrations` + `registrations2` (per year copies), participants 2/3 as columns | Duplicated schema; not scalable | `conferences` + `registrations` + `registration_attendees` |
| `payments(status enum Pending/Paid)` no amount/ref | Cannot reconcile | One `payments` table with bill id, amount_cents, signed callback log |
| `posts.content varchar(1000)` | Truncates content | `TEXT`/`LONGTEXT`, separate `events` and `posts` |
| latin1 in map_agm | Mojibake risk | utf8mb4 in new DB (converted during ETL) |
| No audit, no consent, no retention | PDPA gap | `audit_logs`, `consents`, soft deletes + purge job |
| Password reset sets a fixed password | Account takeover | Laravel hashed, expiring, single-use reset tokens |

## 3. New schema (database `maprosth_app`)
Types: `id` = BIGINT UNSIGNED unless noted. All tables have `created_at`, `updated_at` (UTC). `(E)` = encrypted at rest with Laravel `encrypted` cast (APP_KEY). `(H)` = HMAC-SHA256 blind index (key `PII_INDEX_KEY`, separate from APP_KEY).

### Identity and access
- **users**: id, email (UNIQUE), password (bcrypt, same hashes as legacy), email_verified_at, status ENUM(`pending`,`active`,`suspended`,`lapsed`), two_factor_secret (E), two_factor_recovery_codes (E), two_factor_confirmed_at, last_login_at, last_login_ip, failed_login_count, locked_until, legacy_user_id (UNIQUE NULL), remember_token, deleted_at.
- **roles**, **permissions**, **model_has_roles**, **model_has_permissions**, **role_has_permissions** (spatie). Roles: `super_admin`, `admin`, `membership_officer`, `treasurer`, `editor`, `member`. Legacy `roles(user_id)` rows -> `admin`.
- **password_reset_tokens** (email, token HASHED, created_at; expires 60 min, single use), **sessions** (DB driver), **personal_access_tokens** (for the membership-check API, scoped abilities, expiring).

### Members
- **member_profiles**: id, user_id (UNIQUE FK users), title, full_name, sex, organization, practice, member_type, mdc_no (VARCHAR 20), nric (E), nric_hash (H, UNIQUE), mobile (E), office_tel (E), fax (E), address_line1 (E), address_line2 (E), postcode CHAR(5), city, state, joined_on DATE, renewal_due_on DATE, avatar_path, legacy fields kept in `legacy_json` (E) for anything unmapped.
- **qualifications**: id, member_profile_id FK, certificate, university, graduation_year SMALLINT, sort_order. (Replaces cert1/uni1/grad1/cert2/uni2/grad2.)
- **memberships**: id, user_id FK, period_start DATE, period_end DATE, status ENUM(`active`,`expired`,`cancelled`), payment_id FK NULL. (History of renewals instead of one overwritten date.)
- **consents**: id, user_id FK NULL, registration_id FK NULL, purpose ENUM(`membership`,`conference`,`marketing`), policy_version, granted_at, withdrawn_at, ip.

### Money
- **payments**: id, uuid (UNIQUE), user_id FK NULL, payable_type, payable_id (membership or registration), provider ENUM(`billplz`,`manual`), provider_bill_id (UNIQUE), amount_cents INT UNSIGNED, currency CHAR(3) DEFAULT 'MYR', status ENUM(`pending`,`paid`,`failed`,`refunded`), paid_at, callback_verified_at, callback_payload (E, JSON), legacy_source (e.g. `vanilla.payment:12`).
- **payment_receipts** (manual bank-in uploads): id, payment_id FK, file_path (private disk), uploaded_by FK users, review_status ENUM(`submitted`,`approved`,`rejected`), reviewed_by FK users, reviewed_at, note.
  - Callback handling: verify Billplz X-Signature (HMAC) before touching status; idempotent on `provider_bill_id`; amount must match expected.

### Conferences / AGM
- **conferences**: id, slug (UNIQUE), year, name, starts_on, ends_on, venue, status ENUM(`draft`,`open`,`closed`), registration_closes_at.
- **fee_categories**: id, conference_id FK, name, amount_cents, member_only BOOL.
- **registrations**: id, conference_id FK, user_id FK NULL, title, full_name, nric_passport (E), nric_hash (H), email, phone (E), institution, practice_address (E), mdc_registration, fee_category_id FK, amount_cents, status ENUM(`pending`,`paid`,`cancelled`), participant_type, meal_preference, dietary_requirements, supporting_document_path (private disk), legacy_source (`agm.registrations:ID` / `agm.registrations2:ID`). UNIQUE (conference_id, nric_hash).
- **registration_attendees**: id, registration_id FK, name, email, sort_order (legacy participant2/3).

### Content
- **posts** (news + announcements): id, type ENUM(`news`,`announcement`), title, slug (UNIQUE), body LONGTEXT (sanitised HTML), cover_image, status ENUM(`draft`,`published`), published_at, author_id FK users, legacy_source.
- **events**: id, title, slug, body, venue, starts_on, ends_on, external_link, cover_image, status, author_id FK, legacy_source.
- **media**: id, disk, path, mime, size, uploaded_by. Public images only (gallery, post covers); everything personal is on the private disk.

### Security and compliance
- **audit_logs** (append-only; app DB user has INSERT+SELECT only): id, actor_id, action (`login`,`login_failed`,`member.viewed`,`member.updated`,`payment.approved`,`export`,...), subject_type, subject_id, ip, user_agent, changes JSON (field names + old/new for non-PII, "changed" only for PII), created_at.
- **email_log**: id, to_hash, template, status, provider_id, sent_at (no body, no raw address beyond hash).
- **jobs**, **failed_jobs**, **cache**: Laravel defaults (queue = database; cPanel cron runs `queue:work --stop-when-empty`).

## 4. Security controls tied to the model
- Encryption keys: `APP_KEY` and `PII_INDEX_KEY` only in server `.env`. **Back them up separately from the DB backups. Losing a key means the encrypted columns are unrecoverable.**
- Uploads (receipts, supporting documents) on a private disk outside the web root; downloaded through signed, expiring, authorised routes.
- Admin and officer roles require 2FA; account lockout after repeated failures; rate limiting on login, reset and registration; CSRF on all forms.
- Membership-check API (`api/check_membership.php` today): token-authenticated, rate-limited, returns only `active/expired`, never PII.
- Admin screens mask NRIC/phone (last 4 digits) by default; revealing is permission-gated and written to `audit_logs`.
- Exports (CSV) permission-gated, audited, watermarked with actor + time.
- Retention: lapsed members anonymised after N years (policy to be set by MAP); conference registrations after N years; failed/pending payments purged after 1 year; soft delete first, hard purge by scheduled job.
- DSAR: admin command `member:export {id}` and `member:erase {id}`.
- HTTPS-only, secure + httponly + samesite cookies, HSTS, CSP, hide PHP version, `.env` outside docroot.
- Backups: nightly DB dump, encrypted (gpg), stored off-server; restore tested before cutover.

## 5. Migration (legacy -> new) rules
Idempotent artisan command `legacy:import --dry-run|--commit`, run on the server. Every row keeps `legacy_*` id so reruns update instead of duplicating.

| Source | -> Target | Transform / checks |
|---|---|---|
| vanilla.user | users + member_profiles + qualifications | keep bcrypt hash; email lower-cased/trimmed; duplicates reported, not merged automatically; `postcode` -> 5-digit string (left pad); `joindate/renewaldate` varchar -> DATE (unparseable -> NULL + report); `ic` -> normalise digits, encrypt + hash; `status` free text -> enum map table (reported if unknown); cert1/2 -> qualifications rows |
| vanilla.roles | model_has_roles | user_id in roles -> `admin` |
| vanilla.payment | payments + payment_receipts | `approved` text -> review_status; `receipt_img` file moved from public to private disk; amount unknown -> NULL + flag |
| vanilla.posts | posts / events | `category` decides target; content kept, truncated rows flagged (varchar(1000) already truncated at source) |
| agm.registrations, registrations2 | conferences (2 rows, years inferred) + registrations + attendees | latin1 -> utf8mb4 conversion; participant2/3 -> attendees; payments.registration_id FK -> payments |
| agm.news, announcements | posts | |
| agm.test | not migrated | |
| wp537 / wp953 | NOT migrated now | Legacy WordPress DBs stay archived read-only until we identify which sites use them (open item) |

Reconciliation report after each run: row counts per table (source vs target), count of flagged rows, checksum of sum(amount), list of unmapped statuses, duplicate emails/NRICs. **No cutover until the report is clean and the user signs it off.**

## 6. Build order
1. Create `maprosth_app` + the 3 DB users (user in cPanel, MySQL Databases).
2. Laravel scaffold on `develop` (Breeze Inertia-Vue, spatie permission, Filament); migrations for this schema.
3. Seed with synthetic data locally; build and test features without real data.
4. Importer written + tested against a synthetic copy of the legacy schema (the schema-only files in `db-schema/schema-only/`).
5. Run importer in `--dry-run` on the server against real data; review report.
6. Staging on `new.maprostho.com.my` with the imported copy; UAT.
7. Cutover plan (see `handoff.md`).

## 7. Decisions needed from MAP
- Retention periods (members, registrations, payments).
- Privacy notice + consent wording (PDPA).
- Who gets which role (admin vs treasurer vs editor).
- Whether NRIC is really needed for membership/AGM, or can be collected only when required (data minimisation).

## Addendum: audit log immutability (what is and is not enforced)

`audit_logs` is append-only **in the application**: the `AuditLog` model throws on `update()` and `delete()`,
and the app never issues such queries. This stops bugs and casual misuse.

It is **not** enforced by the database. cPanel/MySQL on shared hosting cannot grant per-table privileges
(`INSERT`-only on one table), so anyone holding the app's DB credentials, or a SQL injection, could still edit rows.
Mitigations: the app DB user is separate from the migrator and the read-only legacy user; the audit table stores field
names only (never values); and the table should be included in the nightly off-server backup so tampering is detectable.
If MAP later moves to a VPS or managed MySQL, add a DB-level `INSERT`-only grant (or a trigger that rejects UPDATE/DELETE).

## Addendum: what actually got built (2026-12-06 overnight run)

- Admin panel (Filament) with mandatory authenticator-app 2FA, staff-role gate, per-area permissions,
  masked NRIC/phone everywhere, `reveal-pii` permission with an audit entry on every reveal.
- Member auth: new accounts are `pending` until approved, recorded consent (`consents`), 5 bad passwords = 15 min lock,
  12-character minimum password, reset clears `must_reset_password`.
- Not yet built: export action (planned to require `export-data` + audit entry; permission exists, no export button yet),
  DSAR commands, retention purge job, file uploads on private disk.
