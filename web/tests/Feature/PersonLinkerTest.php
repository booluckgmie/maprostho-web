<?php

use App\Models\Conference;
use App\Models\MemberProfile;
use App\Models\Registration;
use App\Models\User;
use App\Services\PersonLinker;
use App\Support\PiiIndex;

test('phone numbers in different formats share one blind index', function () {
    expect(PiiIndex::hashPhone('012-345 6789'))->toBe(PiiIndex::hashPhone('+60 12-3456789'))
        ->and(PiiIndex::hashPhone('60123456789'))->toBe(PiiIndex::hashPhone('0123456789'))
        ->and(PiiIndex::hashPhone('123'))->toBeNull();
});

test('registrations link to the one member who matches by e-mail, NRIC or phone', function () {
    $conf = Conference::factory()->create();
    $byPhone = User::factory()->create(['email' => 'a@example.test']);
    MemberProfile::factory()->create(['user_id' => $byPhone->id, 'mobile' => '012-3456789', 'nric' => '900101-14-1111']);
    $byEmail = User::factory()->create(['email' => 'Person@Example.test']);
    MemberProfile::factory()->create(['user_id' => $byEmail->id, 'mobile' => null, 'nric' => '900101-14-2222']);

    $r1 = Registration::factory()->create(['conference_id' => $conf->id, 'user_id' => null, 'email' => 'other@x.test', 'phone' => '+6012 345 6789', 'nric_passport' => 'ZZ1']);
    $r2 = Registration::factory()->create(['conference_id' => $conf->id, 'user_id' => null, 'email' => 'person@example.test', 'phone' => null, 'nric_passport' => 'ZZ2']);
    $r3 = Registration::factory()->create(['conference_id' => $conf->id, 'user_id' => null, 'email' => 'nobody@x.test', 'phone' => '0199999999', 'nric_passport' => 'ZZ3']);

    $dry = (new PersonLinker)->linkRegistrations(false);
    expect($dry['linked'])->toBe(2)->and($r1->fresh()->user_id)->toBeNull(); // dry run writes nothing

    (new PersonLinker)->linkRegistrations(true);
    expect($r1->fresh()->user_id)->toBe($byPhone->id)
        ->and($r2->fresh()->user_id)->toBe($byEmail->id)
        ->and($r3->fresh()->user_id)->toBeNull();
});

test('an ambiguous phone match is never linked', function () {
    $conf = Conference::factory()->create();
    foreach ([1, 2] as $i) {
        MemberProfile::factory()->create(['user_id' => User::factory()->create()->id, 'mobile' => '0123456789']);
    }
    $reg = Registration::factory()->create(['conference_id' => $conf->id, 'user_id' => null, 'email' => 'q@x.test', 'phone' => '0123456789']);

    $r = (new PersonLinker)->linkRegistrations(true);
    expect($r['ambiguous'])->toBe(1)->and($reg->fresh()->user_id)->toBeNull();
});
