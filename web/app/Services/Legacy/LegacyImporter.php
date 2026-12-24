<?php

namespace App\Services\Legacy;

use App\Models\Event;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\Post;
use App\Models\Qualification;
use App\Models\User;
use App\Support\PiiIndex;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * One-way import from the legacy MySQL databases into the new schema.
 *
 * - Reads ONLY (connection `legacy_vanilla`, ideally a SELECT-only DB user).
 * - Dry-run by default: everything runs inside a transaction that is rolled back.
 * - Idempotent: rows are keyed by legacy_user_id / legacy_source, so re-running does not duplicate.
 * - Duplicate e-mails or NRICs are REPORTED and SKIPPED, never merged or overwritten.
 * - Password hashes (bcrypt) are carried over, EXCEPT hashes that match the old burned fixed
 *   temp password (or are not bcrypt): those are replaced with a random hash and the user must reset.
 * - No personal values are ever written to the report: only legacy ids and reasons.
 */
final class LegacyImporter
{
    /** @var array<string, int> */
    public array $counts = ['users' => 0, 'posts' => 0, 'events' => 0, 'payments' => 0, 'skipped' => 0, 'must_reset' => 0];

    /** @var list<string> */
    public array $problems = [];

    /** @var array<string, int> raw legacy status value => number of members */
    public array $statusCounts = [];

    public function __construct(
        private readonly string $connection = 'legacy_vanilla',
        private readonly ?string $burnedPassword = null,
    ) {}

    /** @return array{counts: array<string,int>, problems: list<string>} */
    public function run(bool $commit): array
    {
        DB::beginTransaction();
        try {
            $this->importUsers();
            $this->importPosts();
            $this->importPayments();
            $commit ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return ['counts' => $this->counts, 'problems' => $this->problems, 'statuses' => $this->statusCounts];
    }

    private function importUsers(): void
    {
        $seenEmails = [];
        $seenNric = [];

        foreach (DB::connection($this->connection)->table('user')->orderBy('id')->cursor() as $row) {
            $email = Str::lower(trim((string) $row->email));
            // Keep the value as entered (may be a passport such as A1234567); the model derives the blind index.
            $nric = filled(trim((string) $row->ic)) ? trim((string) $row->ic) : null;
            $nricKey = $nric !== null ? PiiIndex::normalize($nric) : null;

            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->skip($row->id, 'invalid email');
                continue;
            }
            if (isset($seenEmails[$email]) || User::withTrashed()->where('email', $email)->where(fn ($q) => $q->whereNull('legacy_user_id')->orWhere('legacy_user_id', '!=', $row->id))->exists()) {
                $this->skip($row->id, 'duplicate email');
                continue;
            }
            if ($nricKey && (isset($seenNric[$nricKey]) || $this->nricTaken($nricKey, $row->id))) {
                $this->skip($row->id, 'duplicate NRIC');
                continue;
            }
            $seenEmails[$email] = true;
            $nricKey && $seenNric[$nricKey] = true;
            // Distinct raw status values (not personal data) so unmapped ones are visible in the dry run.
            $statusKey = Str::lower(trim((string) $row->status)) ?: '(empty)';
            $this->statusCounts[$statusKey] = ($this->statusCounts[$statusKey] ?? 0) + 1;

            $usable = $this->looksLikeBcrypt($row->password)
                && ! ($this->burnedPassword && Hash::check($this->burnedPassword, $row->password));
            $usable || $this->counts['must_reset']++;

            $user = User::withTrashed()->firstOrNew(['legacy_user_id' => $row->id]);
            $user->forceFill([
                'legacy_user_id' => $row->id, // not mass-assignable, so firstOrNew() alone never stored it
                'name' => trim((string) $row->name) ?: $email,
                'email' => $email,
                // the `hashed` cast leaves an existing bcrypt hash untouched
                'password' => $usable ? $row->password : Hash::make(Str::random(40)),
                'status' => $this->mapStatus($row->status),
                'must_reset_password' => ! $usable,
            ]);
            // Keep the original sign-up time so "recent members" is meaningful (legacy joindate is empty).
            if (! $user->exists && ($created = $this->date($row->created_at ?? null))) {
                $user->created_at = $created;
            }
            $user->save();

            // via the relation: user_id is deliberately not mass-assignable on MemberProfile
            $profile = $user->profile()->updateOrCreate([], [
                'title' => $row->title, 'full_name' => $user->name, 'sex' => $row->sex,
                'organization' => $row->organization, 'practice' => $row->practice, 'member_type' => $row->type,
                'mdc_no' => $row->mdc_no, 'nric' => $nric, 'mobile' => $row->mtel, 'office_tel' => $row->otel,
                'fax' => $row->fax, 'address_line1' => $row->ad_st1, 'address_line2' => $row->ad_st2,
                'postcode' => $row->postcode !== null ? str_pad((string) $row->postcode, 5, '0', STR_PAD_LEFT) : null,
                'city' => $row->city, 'state' => $row->state,
                'joined_on' => $this->date($row->joindate), 'renewal_due_on' => $this->date($row->renewaldate),
                'avatar_path' => $row->img,
            ]);

            Qualification::where('member_profile_id', $profile->id)->delete();
            foreach ([[$row->cert1, $row->uni1, $row->grad1], [$row->cert2, $row->uni2, $row->grad2]] as $i => [$c, $u, $g]) {
                if ($c || $u) {
                    Qualification::create(['member_profile_id' => $profile->id, 'certificate' => $c, 'university' => $u, 'graduation_year' => $g ?: null, 'sort_order' => $i]);
                }
            }

            if ($end = $this->date($row->renewaldate)) {
                Membership::updateOrCreate(['user_id' => $user->id, 'period_end' => $end], [
                    'period_start' => $this->date($row->joindate) ?? $end,
                    'status' => Carbon::parse($end)->isFuture() ? 'active' : 'expired',
                ]);
            }

            $this->counts['users']++;
        }
    }

    /**
     * Legacy `payment` = a member's uploaded bank-transfer receipt (no amount recorded) plus an approved flag.
     * Imported as a manual Payment (amount unknown) with its receipt; the image files themselves are not moved.
     */
    private function importPayments(): void
    {
        foreach (DB::connection($this->connection)->table('payment')->orderBy('id')->cursor() as $row) {
            $user = User::withTrashed()->where('legacy_user_id', $row->user_id)->first();
            if (! $user) {
                $this->skip($row->id, 'payment: member not imported');
                continue;
            }
            $approved = Str::lower(trim((string) $row->approved)) === 'approved';
            $uploaded = $this->date($row->uploaded_date);
            $membership = $user->memberships()->latest('period_end')->first();

            $payment = Payment::updateOrCreate(['legacy_source' => "vanilla.payment.{$row->id}"], [
                'user_id' => $user->id,
                'payable_type' => $membership?->getMorphClass(), 'payable_id' => $membership?->id,
                'provider' => 'manual', 'amount_cents' => null,
                'status' => $approved ? Payment::PAID : Payment::PENDING,
                'paid_at' => $approved ? $uploaded : null,
            ]);
            $payment->forceFill(['created_at' => $uploaded ?? now()])->saveQuietly();

            $receipt = PaymentReceipt::firstOrNew(['payment_id' => $payment->id]);
            $receipt->fill(['file_path' => (string) $row->receipt_img, 'uploaded_by' => $user->id, 'note' => filled($row->payment_desc) ? Str::limit(trim((string) $row->payment_desc), 250, '') : null]);
            $receipt->forceFill(['review_status' => $approved ? 'approved' : 'submitted'])->save();
            $this->counts['payments']++;
        }
    }

    private function importPosts(): void
    {
        foreach (DB::connection($this->connection)->table('posts')->orderBy('id')->cursor() as $row) {
            $isEvent = in_array(Str::lower((string) $row->category), ['event', 'events', 'webinar'], true) || $row->set_date !== null;
            $slug = Str::slug($row->title).'-'.$row->id;

            if ($isEvent) {
                Event::updateOrCreate(['legacy_source' => "vanilla.posts.{$row->id}"], [
                    'title' => $row->title, 'slug' => $slug, 'body' => $row->content, 'venue' => $row->venue,
                    'starts_on' => $this->date($row->set_date), 'external_link' => $row->link, 'status' => 'published',
                    'cover_image' => $this->legacyImage($row->img_one ?? null),
                ]);
                $this->counts['events']++;
            } else {
                Post::updateOrCreate(['legacy_source' => "vanilla.posts.{$row->id}"], [
                    'type' => 'news', 'title' => $row->title, 'slug' => $slug, 'body' => $row->content,
                    'status' => 'published', 'published_at' => $this->date($row->timestamp),
                    'cover_image' => $this->legacyImage($row->img_one ?? null),
                ]);
                $this->counts['posts']++;
            }
        }
    }

    /** Old uploads were saved in img/post_img/. Only the file name is kept; the files are copied to public/img/post_img/ by hand. */
    private function legacyImage(?string $file): ?string
    {
        $file = trim((string) $file);

        return $file === '' ? null : 'legacy/post_img/'.basename($file);
    }

    private function skip(int|string $legacyId, string $reason): void
    {
        $this->counts['skipped']++;
        $this->problems[] = "legacy user #{$legacyId}: {$reason}";
    }

    private function nricTaken(string $nric, int|string $legacyId): bool
    {
        return MemberProfile::where('nric_hash', PiiIndex::hash(PiiIndex::normalize($nric)))
            ->whereHas('user', fn ($q) => $q->where('legacy_user_id', '!=', $legacyId))
            ->exists();
    }

    private function looksLikeBcrypt(?string $hash): bool
    {
        return is_string($hash) && preg_match('/^\$2[aby]\$\d{2}\$.{53}$/', $hash) === 1;
    }

    private function mapStatus(?string $status): string
    {
        return match (Str::lower(trim((string) $status))) {
            'active', 'approved', 'activated' => User::STATUS_ACTIVE,
            'suspended', 'deactivated', 'inactive' => User::STATUS_SUSPENDED,
            'lapsed', 'expired' => User::STATUS_LAPSED,
            default => User::STATUS_PENDING,
        };
    }

    private function date(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '' || str_starts_with((string) $value, '0000')) {
            return null;
        }
        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
