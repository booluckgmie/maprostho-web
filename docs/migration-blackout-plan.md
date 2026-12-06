# MAP website migration: blackout plan and communications

**Blackout day:** Tuesday 29 December 2026, 00:00 to 23:59 (Malaysia time, MYT)
**Target address after migration:** https://new.maprostho.com.my (current site stays reachable until sign-off)
**Status:** DRAFT for management approval. Items marked **[CONFIRM]** need an answer before the dates are announced.

---

## 1. What "blackout" means

For 24 hours on 29 Dec 2026 the member-facing functions of the current site are switched off so the data can be copied without anyone changing it mid-copy.

| Function | During blackout |
|---|---|
| Member login, profile edits, renewals | Unavailable |
| Online payments (Billplz) and receipt uploads | Unavailable |
| Conference / AGM registration | Unavailable |
| Public pages (about, news, events) | Show a maintenance notice, or stay read-only **[CONFIRM]** |
| Membership check API (`/api/check_membership.php`) | Unavailable. Tell any partner that uses it **[CONFIRM who]** |
| Secretariat email and phone | Normal |

**Deadline for members:** payments and renewals must be completed by **Monday 28 Dec 2026, 23:59 MYT**. Anything done after the deadline will not be carried into the new system and would have to be repeated.

## 2. Timeline

| When | Action | Owner |
|---|---|---|
| By Tue 8 Dec | Management approves this plan and the date | President / Secretary |
| Wed 9 Dec | Send **Email A** (management briefing) | Project lead |
| Thu 10 Dec | Send **Email B** (first member notice). Put a banner on the current site | Secretariat |
| Tue 15 Dec | Reminder 1 to members with unpaid / lapsed renewals (see section 5) | Secretariat |
| Tue 22 Dec | Reminder 2 (**Email C**) | Secretariat |
| Sat 26 Dec | Dry run: full import into the new database from a fresh copy, check counts (section 4) | Project lead |
| Sun 27 Dec | Final reminder, 24 hours left | Secretariat |
| **Mon 28 Dec 23:59** | **Payment and renewal deadline** | Members |
| **Tue 29 Dec 00:00** | **Blackout starts**: maintenance notice on, logins and payments off | Project lead |
| Tue 29 Dec, morning | Take the final copy of the old database, load it into the new one | Project lead |
| Tue 29 Dec, afternoon | Check the new site (section 4), sign-off by one management representative | Management + project lead |
| Tue 29 Dec 23:59 | Go-live decision. If any check fails, run the rollback (section 6) | Project lead |
| Wed 30 Dec | Send **Email D** (back online), watch for problems all day | Secretariat |
| Wed 30 Dec to Fri 8 Jan | Hyper-care: fast fixes, daily check of payments and logins | Project lead |

## 3. Cut-over steps on 29 Dec (technical)

1. **00:00** Turn on the maintenance page on the old site. Disable Billplz callbacks pointing at the old site, or note the last callback received.
2. Take a full export of the old databases (members and registrations). Record the time of the export. Store the files privately; they contain personal data.
3. Convert the export for the new system and load it into the new database (`maprosth_vfilament`) using the same importer used for the test data. Run it in "dry run" first, then commit.
4. Run the person-linking step so registrations match members by email, NRIC or phone.
5. Check the figures in section 4 against the old site.
6. Confirm the server settings: production mode, debug off, **no dev admin bypass**, the two secret keys in place, mail sending working, Billplz **live** keys set **[CONFIRM keys from MAP]**.
7. Create the real administrator account(s) with strong passwords. Remove all demo accounts.
8. Point the live address (or `new.maprostho.com.my`) at the new site and lower caching so a rollback is quick.
9. Send a test email (password reset) and make one real small test payment, then refund or reverse it.

Passwords: members keep their existing passwords (the old hashes are copied unchanged). Accounts that were still on the old shared temporary password are forced to reset.

## 4. Verification checklist (sign-off)

Record the number from the old site next to the new one. They must match.

| Check | Old | New |
|---|---|---|
| Members (all) | | |
| Members by category (student / ordinary / associate / life) | | |
| Active vs inactive members | | |
| Membership renewal dates present | | |
| Paid payments (count) | | |
| Registrations for the latest AGM | | |
| Events and news posts | | |

Functional checks: a member can log in and see their own profile; a staff user sees the admin panel; masked NRIC shows `xxxxxx-xx-****`; a payment test completes; the Finance reports page loads and the CSV export downloads; the confirmation email arrives.

## 5. Who should be reminded to pay or renew

From the new Finance reports page (run on the day the reminder goes out):

- Members with a renewal date in the past (arrears), largest balance first.
- Members with **no** renewal date on file. These cannot be calculated and need the secretariat to check by hand.
- Life members are excluded; they do not renew.

Test data on 6 Dec 2026 showed about 108 members with lapsed renewals (estimated RM 28,970 at RM 30 student / RM 80 ordinary and associate) and 82 paying members with no renewal date. **Re-run on the day**: the numbers will have changed. Confirm the fee amounts with MAP before quoting any amount to members **[CONFIRM]**.

Send reminders from the secretariat mailbox in small batches (for example 50 per hour) so mail providers do not mark them as spam.

## 6. Rollback

Trigger: any section 4 check fails and cannot be fixed before 23:59.

1. Keep the old site and its databases untouched throughout (copy, never move).
2. Turn the maintenance page off on the old site and re-enable Billplz callbacks.
3. Leave the new site private; fix and re-plan a new date.
4. Tell members with a short notice (use Email D, "postponed" version in section 8).

Because the old data is never changed, rollback loses nothing, provided the old site was left in maintenance mode only (not edited) during the day.

## 7. Risks

| Risk | Mitigation |
|---|---|
| Payment made right at the deadline is missed | Deadline is the evening before; secretariat checks Billplz for pending items on 29 Dec morning and adds them by hand |
| Members confused or locked out | Clear emails, banner, secretariat contact; passwords are carried over |
| Real data loaded incorrectly | Dry run on 26 Dec; counts compared on the day |
| Emails marked as spam | Batches, SPF/DKIM set up on the sending domain **[CONFIRM with host]** |
| Billplz live keys not ready | Ask MAP now; if not ready, keep manual bank-in with receipt upload for the first days |
| Personal data exposure in files | Export files kept private, deleted after sign-off |

## 8. Draft emails

Replace the items in square brackets. Send from the secretariat address.

### Email A: management briefing

**To:** President, Secretary, Treasurer, Executive Council
**Subject:** For approval: website migration blackout on 29 December 2026

Dear [Name / Council members],

The new MAP website is ready for its final move from the current system. To copy the member and payment records safely, we need a one-day blackout:

- **Blackout day:** Tuesday 29 December 2026 (00:00 to 23:59)
- **Member deadline for payments and renewals:** Monday 28 December 2026, 23:59
- **During the blackout:** login, renewals, online payments and conference registration will be unavailable. The secretariat email and phone stay open.

What we need from management by **8 December**:
1. Approval of the date.
2. Confirmation of the annual fee amounts we will quote to members (Student RM 30, Ordinary and Associate RM 80, Life one-off RM 880).
3. The Billplz live account details for the new site, or a decision to keep bank-in with receipt upload for the first days.
4. One named person to sign off the new site on 29 December.

A full plan with the timeline, checks and rollback is attached. Members will be told on 10 December, with reminders on 15 and 22 December.

Thank you,
[Name]
[Role], [Contact]

### Email B: members, first notice (10 Dec)

**To:** All members (use blind copy or the mailing tool)
**Subject:** Please pay and renew before 28 December: MAP website upgrade on 29 December

Dear [Title and Name / Dear Member],

We are moving to a new, faster MAP website. To move your records safely, the website will be **unavailable for one day: Tuesday 29 December 2026**.

**What you need to do**
- **Make any payment and renew your membership by Monday 28 December 2026, 11:59 pm.**
- Payments or renewals made after that time will not be carried over automatically and may need to be done again.

**What stays the same**
- Your login email and password will continue to work on the new site.
- Your membership details and history will be moved for you.

**During 29 December**
- You will not be able to log in, pay, renew or register for events online.
- For urgent matters, email [secretariat email] or call [phone].

If you are unsure whether your renewal is due, write to us and we will check.

Thank you for your support.

[Name]
[Role], Malaysian Association for Prosthodontics

*(Bahasa Malaysia version, short)*
**Subjek:** Sila jelaskan bayaran dan perbaharui keahlian sebelum 28 Disember: Naik taraf laman web MAP pada 29 Disember

Ahli yang dihormati,
Laman web MAP akan **tidak dapat diakses selama satu hari pada Selasa, 29 Disember 2026** bagi tujuan pemindahan data ke sistem baharu. Sila **jelaskan sebarang bayaran dan perbaharui keahlian sebelum Isnin, 28 Disember 2026, 11:59 malam**. Bayaran selepas waktu tersebut mungkin perlu dibuat semula. Kata laluan anda tidak berubah. Untuk perkara segera, hubungi [emel] atau [telefon].
Terima kasih.

### Email C: reminder to members with lapsed renewals (15 and 22 Dec)

**Subject:** Reminder: renew your MAP membership by 28 December

Dear [Name],

Our records show your MAP membership renewal was due on [date]. Please renew **before 28 December 2026, 11:59 pm**, as the website will be offline for a system upgrade on 29 December.

[Amount outstanding, once fees are confirmed: RM ___] [How to pay: link or bank details]

If you believe this is a mistake, or you have already paid, please reply with your payment receipt and we will update your record.

Thank you,
[Name], MAP Secretariat

### Email D: back online (30 Dec)

**Subject:** The new MAP website is now live

Dear Member,

Thank you for your patience. The new MAP website is now live at [address]. Log in with your existing email and password. If you cannot log in, use "Forgot password" or write to [secretariat email].

You can now: view your profile, see upcoming events and conferences, and renew online.

If you made a payment on or just before 28 December and cannot see it, send us the receipt and we will correct it quickly.

*Postponed version:* "The planned upgrade on 29 December has been postponed to a new date. Your current login and payments continue to work as normal. We will inform you again at least two weeks before the new date."

## 9. Open items before announcing

- [ ] Management approves the date and plan
- [ ] Fee amounts confirmed (including whether inactive members still owe fees)
- [ ] Billplz live keys, or a decision to use bank-in with receipts for the first days
- [ ] Sending email address and mail account for bulk reminders (SPF / DKIM checked)
- [ ] Named sign-off person on 29 Dec
- [ ] Maintenance notice wording and banner on the old site
- [ ] Whether any partner uses the membership check API
- [ ] Data protection notice (PDPA) wording on the new site approved by management
