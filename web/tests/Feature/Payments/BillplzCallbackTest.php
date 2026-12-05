<?php

use App\Models\Payment;
use App\Services\Billplz\BillplzSignature;

const BP_KEY = 'S-s7b4yWpp9h7rrkNM1i3Z_g';

beforeEach(fn () => config(['services.billplz.x_signature_key' => BP_KEY]));

function signedCallback(array $fields): array
{
    return $fields + ['x_signature' => BillplzSignature::sign($fields, BP_KEY)];
}

test('signature matches Billplz published redirect example', function () {
    $params = ['billplz' => ['id' => 'zq0tm2wc', 'paid' => 'true', 'paid_at' => '2018-09-27 15:15:09 +0800']];

    expect(BillplzSignature::sign($params, BP_KEY))
        ->toBe('4aab095fe5a39b1d534500988f9a0cb085cd1b6d5bbb55dd4e02ea6fa102b47b');
});

test('callback with bad signature is rejected and changes nothing', function () {
    $p = Payment::factory()->create(['provider_bill_id' => 'bill1', 'amount_cents' => 5000]);

    $this->post('/webhooks/billplz', ['id' => 'bill1', 'paid' => 'true', 'paid_amount' => '5000', 'x_signature' => 'deadbeef'])
        ->assertForbidden();

    expect($p->fresh()->status)->toBe(Payment::PENDING);
});

test('valid callback marks payment paid, and a replay is a no-op', function () {
    $p = Payment::factory()->create(['provider_bill_id' => 'bill2', 'amount_cents' => 5000]);
    $body = signedCallback(['id' => 'bill2', 'paid' => 'true', 'paid_amount' => '5000', 'paid_at' => '2026-01-01 10:00:00 +0800']);

    $this->post('/webhooks/billplz', $body)->assertOk()->assertSee('paid');
    $paidAt = $p->fresh()->paid_at;
    expect($p->fresh()->status)->toBe(Payment::PAID);

    $this->post('/webhooks/billplz', $body)->assertOk()->assertSee('duplicate');
    expect($p->fresh()->paid_at->equalTo($paidAt))->toBeTrue();
});

test('signature is checked on the raw body, so a value with trailing space still verifies', function () {
    $p = Payment::factory()->create(['provider_bill_id' => 'bill5', 'amount_cents' => 5000]);
    $fields = ['id' => 'bill5', 'paid' => 'true', 'paid_amount' => '5000', 'name' => 'Ali Bin Abu '];
    $body = http_build_query($fields + ['x_signature' => BillplzSignature::sign($fields, BP_KEY)]);

    // Laravel's TrimStrings middleware would strip the trailing space from parsed input.
    $this->call('POST', '/webhooks/billplz', [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], $body)
        ->assertOk()->assertSee('paid');

    expect($p->fresh()->status)->toBe(Payment::PAID);
});

test('amount mismatch is not accepted as paid', function () {
    $p = Payment::factory()->create(['provider_bill_id' => 'bill3', 'amount_cents' => 5000]);

    $this->post('/webhooks/billplz', signedCallback(['id' => 'bill3', 'paid' => 'true', 'paid_amount' => '100']))
        ->assertOk()->assertSee('mismatch');

    expect($p->fresh()->status)->toBe(Payment::FAILED);
});

test('legacy callback paths accept POST bodies', function () {
    Payment::factory()->create(['provider_bill_id' => 'bill4', 'amount_cents' => 5000]);
    $body = signedCallback(['id' => 'bill4', 'paid' => 'true', 'paid_amount' => '5000']);

    foreach (['/auth/callback.php', '/admin/callback.php', '/agm2025/callback.php'] as $path) {
        $this->post($path, $body)->assertOk();
    }
});
