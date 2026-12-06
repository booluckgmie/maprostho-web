<?php

use App\Models\MemberProfile;
use App\Models\User;
use App\Services\Legacy\LegacyImporter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

const BURNED = 'synthetic-burned-temp-pw';

beforeEach(function () {
    // The "legacy" DB is a throwaway in-memory SQLite DB with the legacy table shapes. All rows are fake.
    config(['database.connections.legacy_vanilla' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy_vanilla');
    $s = Schema::connection('legacy_vanilla');

    $s->create('user', function (Blueprint $t) {
        $t->integer('id')->primary();
        foreach (['email', 'password', 'img', 'title', 'name', 'sex', 'organization', 'ad_st1', 'ad_st2', 'city', 'state', 'mtel', 'otel', 'fax',
            'cert1', 'uni1', 'cert2', 'uni2', 'joindate', 'renewaldate', 'status', 'ic', 'practice', 'type'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['postcode', 'grad1', 'grad2', 'mdc_no'] as $c) {
            $t->integer($c)->nullable();
        }
    });
    $s->create('payment', function (Blueprint $t) {
        $t->integer('id')->primary();
        $t->integer('user_id')->nullable();
        foreach (['uploaded_date', 'receipt_img', 'approved', 'payment_desc'] as $c) {
            $t->string($c)->nullable();
        }
    });
    $s->create('posts', function (Blueprint $t) {
        $t->integer('id')->primary();
        foreach (['title', 'content', 'link', 'timestamp', 'set_date', 'venue', 'author', 'category', 'img_one'] as $c) {
            $t->string($c)->nullable();
        }
    });
});

function legacyUser(array $o = []): void
{
    DB::connection('legacy_vanilla')->table('user')->insert($o + [
        'id' => 1, 'email' => 'a@example.test', 'password' => Hash::make('x-real-password'), 'name' => 'Fake Person',
        'status' => 'active', 'ic' => '900101-14-5678', 'postcode' => 5150, 'joindate' => '2020-01-01', 'renewaldate' => '2099-12-31',
        'mtel' => '012-0000000', 'cert1' => 'MClinDent', 'uni1' => 'UM', 'grad1' => 2018,
    ]);
}

test('dry run reports but writes nothing; commit writes', function () {
    legacyUser();

    $dry = (new LegacyImporter('legacy_vanilla'))->run(commit: false);
    expect($dry['counts']['users'])->toBe(1)->and(User::count())->toBe(0);

    (new LegacyImporter('legacy_vanilla'))->run(commit: true);
    $user = User::firstWhere('email', 'a@example.test');
    expect($user->status)->toBe('active')
        ->and($user->must_reset_password)->toBeFalse()
        ->and(Hash::check('x-real-password', $user->password))->toBeTrue() // legacy bcrypt still works
        ->and($user->profile->postcode)->toBe('05150')
        ->and($user->profile->nric)->toBe('900101-14-5678') // kept as entered, not stripped
        ->and($user->memberships()->count())->toBe(1);
});

test('passport numbers keep their letters and are found by the membership check', function () {
    legacyUser(['id' => 1, 'ic' => 'A1234567']);
    (new LegacyImporter('legacy_vanilla'))->run(commit: true);

    expect(User::first()->profile->nric)->toBe('A1234567');
    $this->postJson('/api/check_membership.php', ['ic' => 'a-1234567'])->assertJson(['found' => true]);
});

test('the dry run lists raw legacy status values so unmapped ones are visible', function () {
    legacyUser(['id' => 1, 'status' => 'Active']);
    legacyUser(['id' => 2, 'email' => 'b@example.test', 'ic' => '850505-10-1111', 'status' => 'Weird']);

    $r = (new LegacyImporter('legacy_vanilla'))->run(commit: false);

    expect($r['statuses'])->toBe(['active' => 1, 'weird' => 1]);
});

test('re-running the import does not duplicate', function () {
    legacyUser();
    (new LegacyImporter('legacy_vanilla'))->run(commit: true);
    (new LegacyImporter('legacy_vanilla'))->run(commit: true);

    expect(User::count())->toBe(1)->and(MemberProfile::count())->toBe(1);
});

test('duplicate emails and NRICs are skipped and reported without personal data', function () {
    legacyUser(['id' => 1]);
    legacyUser(['id' => 2, 'email' => 'A@example.test', 'ic' => '850505-10-1111']); // same email, different case
    legacyUser(['id' => 3, 'email' => 'c@example.test']);                           // same NRIC as #1

    $r = (new LegacyImporter('legacy_vanilla'))->run(commit: true);

    expect($r['counts']['users'])->toBe(1)->and($r['counts']['skipped'])->toBe(2)
        ->and(implode(' ', $r['problems']))->toContain('#2')->toContain('#3')
        ->not->toContain('example.test')->not->toContain('5678');
});

test('accounts still on the burned temp password are forced to reset and the hash is not carried over', function () {
    legacyUser(['id' => 1, 'password' => Hash::make(BURNED)]);

    $r = (new LegacyImporter('legacy_vanilla', BURNED))->run(commit: true);

    $user = User::first();
    expect($r['counts']['must_reset'])->toBe(1)
        ->and($user->must_reset_password)->toBeTrue()
        ->and(Hash::check(BURNED, $user->password))->toBeFalse();
});

test('non-bcrypt legacy hashes are not trusted', function () {
    legacyUser(['id' => 1, 'password' => 'plain-text-password']);

    (new LegacyImporter('legacy_vanilla'))->run(commit: true);

    expect(User::first()->must_reset_password)->toBeTrue();
});

test('posts with a date become events, others become news', function () {
    $db = DB::connection('legacy_vanilla')->table('posts');
    $db->insert(['id' => 1, 'title' => 'AGM', 'content' => 'x', 'set_date' => '2026-07-10', 'venue' => 'KL', 'category' => 'event']);
    $db->insert(['id' => 2, 'title' => 'News item', 'content' => 'y', 'timestamp' => '2025-01-01 10:00:00', 'category' => 'news']);

    $r = (new LegacyImporter('legacy_vanilla'))->run(commit: true);

    expect($r['counts']['events'])->toBe(1)->and($r['counts']['posts'])->toBe(1);
});

test('uploaded receipts become manual payments: approved ones are paid, others pending, orphans skipped', function () {
    legacyUser();
    $legacy = DB::connection('legacy_vanilla')->table('payment');
    $legacy->insert(['id' => 10, 'user_id' => 1, 'uploaded_date' => '2025-03-01 10:00:00', 'receipt_img' => '../x/a.png', 'approved' => 'approved', 'payment_desc' => 'fake']);
    $legacy->insert(['id' => 11, 'user_id' => 1, 'uploaded_date' => '2025-04-01 10:00:00', 'receipt_img' => '../x/b.pdf', 'approved' => 'pending']);
    $legacy->insert(['id' => 12, 'user_id' => 999, 'uploaded_date' => '2025-04-02 10:00:00', 'receipt_img' => '../x/c.png', 'approved' => 'approved']);

    $r = (new LegacyImporter('legacy_vanilla'))->run(commit: true);
    expect($r['counts']['payments'])->toBe(2)->and($r['counts']['skipped'])->toBe(1)
        ->and(\App\Models\Payment::where('status', 'paid')->count())->toBe(1)
        ->and(\App\Models\Payment::where('status', 'pending')->count())->toBe(1)
        ->and(\App\Models\PaymentReceipt::where('review_status', 'approved')->count())->toBe(1);

    (new LegacyImporter('legacy_vanilla'))->run(commit: true); // idempotent
    expect(\App\Models\Payment::count())->toBe(2);
});
