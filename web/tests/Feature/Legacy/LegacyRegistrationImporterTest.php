<?php

use App\Models\Conference;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Services\Legacy\LegacyRegistrationImporter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config(['database.connections.legacy_agm' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy_agm');
    $s = Schema::connection('legacy_agm');
    foreach (['registrations', 'registrations2'] as $table) {
        $s->create($table, function (Blueprint $t) {
            $t->integer('id')->primary();
            foreach (['title', 'full_name', 'nric_passport', 'email', 'phone_mobile', 'institution', 'addpractise', 'mdc_registration',
                'attendance_category', 'status', 'participant2_name', 'participant2_email', 'participant3_name', 'participant3_email',
                'created_at', 'participant_type', 'supporting_document', 'meal_preference', 'special_dietary_requirements'] as $c) {
                $t->string($c)->nullable();
            }
            $t->decimal('amount', 10, 2)->nullable();
        });
    }
    $s->create('payments', function (Blueprint $t) {
        $t->integer('id')->primary();
        $t->string('bill_id')->nullable();
        $t->integer('registration_id')->nullable();
        $t->string('status')->nullable();
    });
});

function legacyReg(array $o = [], string $table = 'registrations'): void
{
    DB::connection('legacy_agm')->table($table)->insert($o + [
        'id' => 1, 'full_name' => 'Fake Attendee', 'nric_passport' => '900101-14-5678', 'email' => 'Reg@Example.test',
        'phone_mobile' => '012-0000000', 'attendance_category' => 'Member', 'amount' => 350.50, 'status' => 'Paid',
        'participant2_name' => 'Guest Two', 'participant2_email' => 'g2@example.test', 'created_at' => '2025-03-01 10:00:00',
    ]);
}

test('dry run writes nothing, not even the conference; commit imports with money as cents', function () {
    legacyReg();
    DB::connection('legacy_agm')->table('payments')->insert(['id' => 1, 'bill_id' => 'bill_abc', 'registration_id' => 1, 'status' => 'Paid']);

    $dry = (new LegacyRegistrationImporter('legacy_agm'))->run(2025, commit: false);
    expect($dry['counts']['registrations'])->toBe(1)->and(Registration::count())->toBe(0)->and(Conference::count())->toBe(0);

    (new LegacyRegistrationImporter('legacy_agm'))->run(2025, commit: true);
    $r = Registration::first();
    expect($r->amount_cents)->toBe(35050)
        ->and($r->status)->toBe('paid')
        ->and($r->email)->toBe('reg@example.test')
        ->and($r->nric_passport)->toBe('900101-14-5678')
        ->and($r->attendees)->toHaveCount(1)
        ->and($r->feeCategory->name)->toBe('Member')
        ->and(Payment::first())->provider_bill_id->toBe('bill_abc')->status->toBe('paid')->paid_at->toBeNull();
    expect(Payment::first()->payable->is($r))->toBeTrue();
});

test('re-running does not duplicate', function () {
    legacyReg();
    DB::connection('legacy_agm')->table('payments')->insert(['id' => 1, 'bill_id' => 'b1', 'registration_id' => 1, 'status' => 'Pending']);

    foreach ([1, 2] as $_) {
        (new LegacyRegistrationImporter('legacy_agm'))->run(2025, commit: true);
    }

    expect(Registration::count())->toBe(1)->and(Payment::count())->toBe(1)->and(Conference::count())->toBe(1);
});

test('duplicate NRIC, bad rows and orphan payments are skipped and reported without personal data', function () {
    legacyReg(['id' => 1]);
    legacyReg(['id' => 2, 'email' => 'other@example.test', 'nric_passport' => '900101145678']); // same NRIC
    legacyReg(['id' => 3, 'email' => 'not-an-email', 'nric_passport' => '850505-10-1111']);
    DB::connection('legacy_agm')->table('payments')->insert(['id' => 9, 'bill_id' => 'x', 'registration_id' => 3, 'status' => 'Paid']);

    $r = (new LegacyRegistrationImporter('legacy_agm'))->run(2025, commit: true);

    expect($r['counts']['registrations'])->toBe(1)->and($r['counts']['skipped'])->toBe(3)
        ->and(implode(' ', $r['problems']))->toContain('#2')->toContain('#3')->toContain('payment #9')
        ->not->toContain('example.test')->not->toContain('5678');
});

test('registrations are linked to a member account with the same email', function () {
    User::factory()->create(['email' => 'reg@example.test']);
    legacyReg();

    (new LegacyRegistrationImporter('legacy_agm'))->run(2025, commit: true);

    expect(Registration::first()->user_id)->not->toBeNull();
});

test('registrations2 imports without touching payments, and unknown tables are refused', function () {
    legacyReg([], 'registrations2');

    $r = (new LegacyRegistrationImporter('legacy_agm', 'registrations2'))->run(2024, commit: true);

    expect($r['counts']['registrations'])->toBe(1)->and(Conference::first()->slug)->toBe('agm-2024');
    expect(fn () => new LegacyRegistrationImporter('legacy_agm', 'user; drop'))->toThrow(InvalidArgumentException::class);
});
