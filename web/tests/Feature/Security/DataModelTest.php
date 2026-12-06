<?php

use App\Models\AuditLog;
use App\Models\Conference;
use App\Models\MemberProfile;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Support\PiiIndex;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('PII columns are encrypted at rest, not stored in plain text', function () {
    $profile = MemberProfile::factory()->create([
        'nric' => '900101-14-5678',
        'mobile' => '012-3456789',
        'address_line1' => 'No. 12, Jalan Mawar',
    ]);

    $raw = DB::table('member_profiles')->where('id', $profile->id)->first();

    expect($raw->nric)->not->toContain('5678')
        ->and($raw->mobile)->not->toContain('3456789')
        ->and($raw->address_line1)->not->toContain('Mawar');

    // ...but the model decrypts transparently
    expect($profile->fresh()->nric)->toBe('900101-14-5678');
});

test('blind index ignores formatting and is derived from the stored NRIC', function () {
    $a = MemberProfile::factory()->create(['nric' => '900101-14-5678']);

    expect($a->nric_hash)->toBe(PiiIndex::hash('900101145678'))
        ->and($a->nric_hash)->toHaveLength(64);

    // changing the NRIC re-derives the hash, so it can never drift
    $a->update(['nric' => '850505-10-1111']);
    expect($a->fresh()->nric_hash)->toBe(PiiIndex::hash('850505101111'));

    // the hash cannot be set by hand
    $a->update(['nric_hash' => str_repeat('a', 64)]);
    expect($a->fresh()->nric_hash)->toBe(PiiIndex::hash('850505101111'));
});

test('the same NRIC cannot belong to two members', function () {
    MemberProfile::factory()->create(['nric' => '900101-14-5678']);

    expect(fn () => MemberProfile::factory()->create(['nric' => '900101145678']))
        ->toThrow(QueryException::class);
});

test('missing PII key fails loudly instead of hashing with an empty key', function () {
    config(['app.pii_index_key' => '']);

    expect(fn () => PiiIndex::hash('900101145678'))->toThrow(RuntimeException::class);
});

test('masking shows only the last four characters', function () {
    expect(PiiIndex::maskIdentifier('900101-14-5678'))->toBe('900101-14-****')
        ->and(PiiIndex::maskIdentifier('A1234567'))->toBe('A123****')
        ->and(PiiIndex::maskIdentifier('12'))->toBe('**')
        ->and(PiiIndex::mask('900101-14-5678'))->toBe('••••••••••5678')
        ->and(PiiIndex::mask('123'))->toBe('•••')
        ->and(PiiIndex::mask(null))->toBeNull();
});

test('postcode keeps its leading zero', function () {
    $profile = MemberProfile::factory()->create(['postcode' => '05150']);

    expect($profile->fresh()->postcode)->toBe('05150');
});

test('audit log rows cannot be updated or deleted', function () {
    $log = AuditLog::record('test.event', User::factory()->create(), ['nric']);

    expect(fn () => $log->update(['action' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);

    // records field names only, never values
    expect($log->changes['fields'])->toBe(['nric']);
});

test('payments get a uuid, store integer cents and encrypt the callback payload', function () {
    $payment = Payment::factory()->create([
        'amount_cents' => 12050,
        'callback_payload' => ['id' => 'abc123', 'paid' => 'true'],
    ]);

    expect($payment->uuid)->toBeString()->toHaveLength(36)
        ->and($payment->amountFormatted())->toBe('120.50')
        ->and($payment->isPaid())->toBeFalse();

    $raw = DB::table('payments')->where('id', $payment->id)->value('callback_payload');
    expect($raw)->not->toContain('abc123');
    expect($payment->fresh()->callback_payload['id'])->toBe('abc123');
});

test('one conference registration per person via the NRIC blind index', function () {
    $conference = Conference::factory()->create();
    Registration::factory()->create(['conference_id' => $conference->id, 'nric_passport' => 'A1234567']);

    expect(fn () => Registration::factory()->create(['conference_id' => $conference->id, 'nric_passport' => 'a-1234567']))
        ->toThrow(QueryException::class);

    // the same person may register for a different conference
    $other = Conference::factory()->create();
    expect(Registration::factory()->create(['conference_id' => $other->id, 'nric_passport' => 'A1234567']))
        ->toBeInstanceOf(Registration::class);
});

test('users default to pending and can be soft deleted', function () {
    $user = User::create(['name' => 'Test', 'email' => 'new@example.test', 'password' => 'secret-password-1']);

    expect($user->fresh()->status)->toBe('pending');

    $user->delete();
    expect(User::withTrashed()->find($user->id))->not->toBeNull()
        ->and(User::find($user->id))->toBeNull();
});
