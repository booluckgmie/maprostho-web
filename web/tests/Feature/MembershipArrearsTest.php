<?php

use App\Services\MembershipArrears;
use Carbon\CarbonImmutable;

$today = CarbonImmutable::parse('2026-12-06');

test('one missed period when due date just passed', function () use ($today) {
    expect(MembershipArrears::owed('ordinary', new DateTimeImmutable('2026-06-05'), $today))->toBe(['fee' => 80, 'years' => 1, 'owed' => 80]);
});

test('each full year since the due date adds a period', function () use ($today) {
    expect(MembershipArrears::owed('student', new DateTimeImmutable('2025-06-05'), $today)['owed'])->toBe(60)   // 2025 + 2026
        ->and(MembershipArrears::owed('ordinary', new DateTimeImmutable('2023-12-06'), $today)['years'])->toBe(4);
});

test('nothing owed for future dates, life members, unknown types or missing dates', function () use ($today) {
    expect(MembershipArrears::owed('ordinary', new DateTimeImmutable('2027-01-01'), $today)['owed'])->toBe(0)
        ->and(MembershipArrears::owed('life', new DateTimeImmutable('2010-01-01'), $today)['owed'])->toBe(0)
        ->and(MembershipArrears::owed('test', new DateTimeImmutable('2010-01-01'), $today)['owed'])->toBe(0)
        ->and(MembershipArrears::owed('ordinary', null, $today)['owed'])->toBe(0);
});
