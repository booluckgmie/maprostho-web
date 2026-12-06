<?php

namespace App\Services\Legacy;

use App\Models\Conference;
use App\Models\FeeCategory;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Support\PiiIndex;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One-way import of one legacy conference registration table (map_agm.registrations or registrations2)
 * plus its Billplz bill links (map_agm.payments) into the new schema.
 *
 * - Reads only, dry-run by default (everything rolls back), idempotent via legacy_source keys.
 * - Duplicate NRIC within the same conference is REPORTED and SKIPPED, never merged.
 * - Reports contain legacy ids and reasons only, never personal values.
 * - Supporting-document paths are copied as text; the files themselves are NOT moved here.
 * - paid_at is left null: the legacy payments table does not record when a bill was paid.
 */
final class LegacyRegistrationImporter
{
    /** @var array<string,int> */
    public array $counts = ['registrations' => 0, 'attendees' => 0, 'payments' => 0, 'linked_users' => 0, 'skipped' => 0];

    /** @var list<string> */
    public array $problems = [];

    /** @var array<string,int> raw legacy status values */
    public array $statusCounts = [];

    public function __construct(
        private readonly string $connection = 'legacy_agm',
        private readonly string $table = 'registrations',
        private readonly bool $withPayments = true,
    ) {
        // The table name is interpolated into a query: allow only the two known legacy tables.
        if (! in_array($table, ['registrations', 'registrations2'], true)) {
            throw new \InvalidArgumentException('Unknown legacy registration table.');
        }
    }

    /** @return array{counts: array<string,int>, problems: list<string>, statuses: array<string,int>} */
    public function run(int $year, bool $commit): array
    {
        DB::beginTransaction();
        try {
            // Created inside the transaction so a dry run leaves no conference behind either.
            $conference = Conference::firstOrCreate(
                ['slug' => "agm-{$year}"],
                ['year' => $year, 'name' => "AGM {$year}", 'status' => 'closed'],
            );
            $this->importRegistrations($conference);
            $this->withPayments && $this->importPayments();
            $this->recordPaidRegistrations();
            $commit ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return ['counts' => $this->counts, 'problems' => $this->problems, 'statuses' => $this->statusCounts];
    }

    private function importRegistrations(Conference $conference): void
    {
        $seen = [];
        $categories = [];

        foreach (DB::connection($this->connection)->table($this->table)->orderBy('id')->cursor() as $row) {
            $source = $this->source($row->id);
            $email = Str::lower(trim((string) $row->email));
            $name = trim((string) $row->full_name);

            if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->skip($row->id, 'missing name or invalid email');
                continue;
            }

            $nric = filled(trim((string) $row->nric_passport)) ? trim((string) $row->nric_passport) : null;
            $key = $nric !== null ? PiiIndex::normalize($nric) : null;
            if ($key !== null) {
                $existing = Registration::where('conference_id', $conference->id)
                    ->where('nric_hash', PiiIndex::hash($key))->where('legacy_source', '!=', $source)->exists();
                if (isset($seen[$key]) || $existing) {
                    $this->skip($row->id, 'duplicate NRIC/passport in this conference');
                    continue;
                }
                $seen[$key] = true;
            }

            $statusKey = Str::lower(trim((string) $row->status)) ?: '(empty)';
            $this->statusCounts[$statusKey] = ($this->statusCounts[$statusKey] ?? 0) + 1;

            $cents = $row->amount !== null ? (int) round(((float) $row->amount) * 100) : null;
            $category = trim((string) $row->attendance_category);
            $feeId = null;
            if ($category !== '') {
                $categories[$category] ??= FeeCategory::firstOrCreate(
                    ['conference_id' => $conference->id, 'name' => $category],
                    ['amount_cents' => $cents ?? 0],
                );
                $feeId = $categories[$category]->id;
            }

            $registration = Registration::firstOrNew(['legacy_source' => $source]);
            $registration->forceFill([
                'conference_id' => $conference->id,
                'user_id' => User::where('email', $email)->value('id'),
                'title' => $row->title, 'full_name' => $name, 'nric_passport' => $nric, 'email' => $email,
                'phone' => filled($row->phone_mobile) ? $row->phone_mobile : null,
                'institution' => $row->institution, 'practice_address' => filled($row->addpractise) ? $row->addpractise : null,
                'mdc_registration' => $row->mdc_registration, 'fee_category_id' => $feeId, 'amount_cents' => $cents,
                'status' => Str::lower((string) $row->status) === 'paid' ? 'paid' : 'pending',
                'participant_type' => $row->participant_type, 'meal_preference' => filled($row->meal_preference) ? $row->meal_preference : null,
                'dietary_requirements' => filled($row->special_dietary_requirements) ? $row->special_dietary_requirements : null,
                'supporting_document_path' => $row->supporting_document,
            ]);
            $registration->created_at = $row->created_at ?? now();
            $registration->save();
            $registration->user_id && $this->counts['linked_users']++;

            $registration->attendees()->delete();
            foreach ([2, 3] as $i => $n) {
                $attName = trim((string) ($row->{"participant{$n}_name"} ?? ''));
                if ($attName !== '') {
                    $registration->attendees()->create([
                        'name' => $attName, 'email' => filled($row->{"participant{$n}_email"}) ? $row->{"participant{$n}_email"} : null, 'sort_order' => $i + 1,
                    ]);
                    $this->counts['attendees']++;
                }
            }
            $this->counts['registrations']++;
        }
    }

    /**
     * The legacy registration row carries its own Paid flag and amount, but the old site kept no payment record for it.
     * Give every paid registration one Payment so the books add up. The old site stored no payment time, so the
     * registration's created time stands in for paid_at (a legacy_source ending ".paid" marks these as approximate).
     */
    private function recordPaidRegistrations(): void
    {
        foreach (Registration::where('legacy_source', 'like', "agm.{$this->table}.%")->where('status', 'paid')->cursor() as $registration) {
            $payment = Payment::firstOrNew(['legacy_source' => $registration->legacy_source.'.paid']);
            if ($payment->exists || $registration->payments()->exists()) {
                continue;
            }
            $payment->forceFill([
                'user_id' => $registration->user_id, 'payable_type' => $registration->getMorphClass(), 'payable_id' => $registration->id,
                'provider' => 'billplz', 'amount_cents' => $registration->amount_cents, 'status' => Payment::PAID,
                'paid_at' => $registration->created_at, 'created_at' => $registration->created_at,
            ])->save();
            $this->counts['payments']++;
        }
    }

    private function importPayments(): void
    {
        // Legacy payments.registration_id references the primary `registrations` table only.
        if ($this->table !== 'registrations') {
            return;
        }
        $seenBills = [];

        foreach (DB::connection($this->connection)->table('payments')->orderBy('id')->cursor() as $row) {
            $source = "agm.payments.{$row->id}";
            $registration = Registration::where('legacy_source', $this->source($row->registration_id))->first();
            $bill = filled($row->bill_id) ? trim((string) $row->bill_id) : null;

            if (! $registration) {
                $this->problems[] = "legacy payment #{$row->id}: registration not imported";
                $this->counts['skipped']++;
                continue;
            }
            if ($bill !== null && (isset($seenBills[$bill]) || Payment::where('provider_bill_id', $bill)->where('legacy_source', '!=', $source)->exists())) {
                $this->problems[] = "legacy payment #{$row->id}: duplicate bill id";
                $this->counts['skipped']++;
                continue;
            }
            $bill !== null && $seenBills[$bill] = true;

            Payment::updateOrCreate(['legacy_source' => $source], [
                'user_id' => $registration->user_id, 'payable_type' => $registration->getMorphClass(), 'payable_id' => $registration->id,
                'provider' => 'billplz', 'provider_bill_id' => $bill, 'amount_cents' => $registration->amount_cents,
                'status' => Str::lower((string) $row->status) === 'paid' ? Payment::PAID : Payment::PENDING,
            ]);
            $this->counts['payments']++;
        }
    }

    private function source(int|string|null $id): string
    {
        return "agm.{$this->table}.{$id}";
    }

    private function skip(int|string $id, string $reason): void
    {
        $this->counts['skipped']++;
        $this->problems[] = "legacy registration #{$id}: {$reason}";
    }
}
