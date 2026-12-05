<?php

use App\Models\Conference;
use App\Models\Consent;
use App\Models\FeeCategory;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Services\Billplz\BillplzSignature;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.billplz.base_url' => 'https://billplz.test/api', 'services.billplz.api_key' => 'test-key',
        'services.billplz.collection_id' => 'col_1', 'services.billplz.x_signature_key' => 'sig-key',
    ]);
    $this->conference = Conference::factory()->create(['slug' => 'agm-2099']);
    $this->fee = FeeCategory::factory()->create(['conference_id' => $this->conference->id, 'name' => 'Member', 'amount_cents' => 35050, 'member_only' => false]);
});

function regPayload(array $o = []): array
{
    return $o + [
        'fee_category_id' => test()->fee->id, 'full_name' => 'Fake Attendee', 'nric_passport' => '900101-14-5678',
        'email' => 'fake@example.test', 'phone' => '012-0000000', 'consent' => true,
        'attendees' => [['name' => 'Guest Two', 'email' => 'g2@example.test'], ['name' => '', 'email' => '']],
    ];
}

test('registering creates a pending registration, a pending payment and recorded consent, then sends the person to Billplz', function () {
    Http::fake(['billplz.test/*' => Http::response(['id' => 'bill_1', 'url' => 'https://billplz.test/bills/bill_1'], 200)]);

    $this->post('/conferences/agm-2099/register', regPayload())->assertRedirect('https://billplz.test/bills/bill_1');

    $r = Registration::sole();
    expect($r->status)->toBe('pending')->and($r->amount_cents)->toBe(35050)->and($r->attendees)->toHaveCount(1);
    $p = Payment::sole();
    expect($p->provider_bill_id)->toBe('bill_1')->and($p->amount_cents)->toBe(35050)->and($p->status)->toBe('pending');
    expect(Consent::where('registration_id', $r->id)->where('purpose', 'conference')->exists())->toBeTrue();
    Http::assertSent(fn ($req) => $req['amount'] == 35050 && $req['collection_id'] === 'col_1' && $req['callback_url'] === route('billplz.callback'));
});

test('the browser cannot choose the price: only the stored category amount is billed', function () {
    Http::fake(['billplz.test/*' => Http::response(['id' => 'bill_1', 'url' => 'https://billplz.test/b'], 200)]);

    $this->post('/conferences/agm-2099/register', regPayload(['amount_cents' => 1, 'amount' => 1]));

    expect(Payment::sole()->amount_cents)->toBe(35050);
    Http::assertSent(fn ($req) => $req['amount'] == 35050);
});

test('a category from another conference or a member-only category for a guest is refused', function () {
    $other = FeeCategory::factory()->create(['amount_cents' => 100]);
    $members = FeeCategory::factory()->create(['conference_id' => $this->conference->id, 'amount_cents' => 100, 'member_only' => true]);
    Http::fake();

    $this->post('/conferences/agm-2099/register', regPayload(['fee_category_id' => $other->id]))->assertSessionHasErrors('fee_category_id');
    $this->post('/conferences/agm-2099/register', regPayload(['fee_category_id' => $members->id]))->assertSessionHasErrors('fee_category_id');

    expect(Registration::count())->toBe(0);
    Http::assertNothingSent();
});

test('consent is required', function () {
    Http::fake();
    $this->post('/conferences/agm-2099/register', regPayload(['consent' => false]))->assertSessionHasErrors('consent');
    expect(Registration::count())->toBe(0);
});

test('a duplicate NRIC for the same conference is refused, however it is typed', function () {
    Http::fake(['billplz.test/*' => Http::response(['id' => 'bill_1', 'url' => 'https://billplz.test/b'], 200)]);
    $this->post('/conferences/agm-2099/register', regPayload());

    $this->post('/conferences/agm-2099/register', regPayload(['nric_passport' => '900101145678', 'email' => 'x@example.test']))
        ->assertSessionHasErrors('nric_passport');

    expect(Registration::count())->toBe(1);
});

test('if Billplz fails nothing is kept, so the person can retry with the same NRIC', function () {
    Http::fake(['billplz.test/*' => Http::sequence()
        ->push(['error' => 'x'], 500)
        ->push(['id' => 'bill_2', 'url' => 'https://billplz.test/b2'], 200)]);

    $this->post('/conferences/agm-2099/register', regPayload())->assertSessionHasErrors('payment');
    expect(Registration::count())->toBe(0)->and(Payment::count())->toBe(0)->and(Consent::count())->toBe(0);

    $this->post('/conferences/agm-2099/register', regPayload())->assertRedirect('https://billplz.test/b2');
    expect(Registration::count())->toBe(1);
});

test('closed conferences cannot be registered for', function () {
    Conference::factory()->closed()->create(['slug' => 'agm-2098']);
    $this->get('/conferences/agm-2098/register')->assertNotFound();
    $this->post('/conferences/agm-2098/register', regPayload())->assertNotFound();
});

test('active members can use member-only categories', function () {
    $members = FeeCategory::factory()->create(['conference_id' => $this->conference->id, 'amount_cents' => 20000, 'member_only' => true]);
    Http::fake(['billplz.test/*' => Http::response(['id' => 'bill_m', 'url' => 'https://billplz.test/bm'], 200)]);
    $user = User::factory()->create(['status' => 'active']);

    $this->actingAs($user)->post('/conferences/agm-2099/register', regPayload(['fee_category_id' => $members->id]))->assertRedirect('https://billplz.test/bm');

    expect(Registration::sole()->user_id)->toBe($user->id);
});

test('a free category needs no payment', function () {
    $free = FeeCategory::factory()->create(['conference_id' => $this->conference->id, 'amount_cents' => 0]);
    Http::fake();

    $this->post('/conferences/agm-2099/register', regPayload(['fee_category_id' => $free->id]))->assertRedirect();

    expect(Registration::sole()->status)->toBe('paid')->and(Payment::count())->toBe(0);
    Http::assertNothingSent();
});

test('a verified Billplz callback marks the registration paid; the thanks page reads our database, not the URL', function () {
    Http::fake(['billplz.test/*' => Http::response(['id' => 'bill_1', 'url' => 'https://billplz.test/b'], 200)]);
    $this->post('/conferences/agm-2099/register', regPayload());
    $payment = Payment::sole();

    $this->get(route('conference.registration.thanks', ['payment' => $payment->uuid, 'billplz' => ['paid' => 'true']]))
        ->assertInertia(fn ($page) => $page->where('status', 'pending')); // a forged redirect query changes nothing

    $fields = ['id' => 'bill_1', 'paid' => 'true', 'paid_amount' => '35050', 'state' => 'paid'];
    $fields['x_signature'] = BillplzSignature::sign($fields, 'sig-key');
    $this->post('/webhooks/billplz', $fields)->assertOk();

    expect(Registration::sole()->status)->toBe('paid');
    $this->get(route('conference.registration.thanks', ['payment' => $payment->uuid]))->assertInertia(fn ($page) => $page->where('status', 'paid'));
});
