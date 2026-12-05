<?php

namespace App\Http\Controllers;

use App\Models\Consent;
use App\Models\Conference;
use App\Models\FeeCategory;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\Billplz\BillplzClient;
use App\Support\PiiIndex;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ConferenceRegistrationController extends Controller
{
    public function create(Conference $conference)
    {
        abort_unless($conference->isOpen(), 404);

        return Inertia::render('Public/ConferenceRegister', [
            'conference' => $conference->only(['name', 'slug', 'year', 'starts_on', 'venue']),
            'fees' => $conference->feeCategories()
                ->when(! auth()->user()?->isActive(), fn ($q) => $q->where('member_only', false))
                ->orderBy('amount_cents')->get(['id', 'name', 'amount_cents']),
        ]);
    }

    public function store(Request $request, Conference $conference, BillplzClient $billplz)
    {
        abort_unless($conference->isOpen(), 404);

        $data = $request->validate([
            'fee_category_id' => ['required', Rule::exists('fee_categories', 'id')->where('conference_id', $conference->id)],
            'title' => ['nullable', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:255'],
            'nric_passport' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'institution' => ['nullable', 'string', 'max:255'],
            'practice_address' => ['nullable', 'string', 'max:500'],
            'mdc_registration' => ['nullable', 'string', 'max:100'],
            'participant_type' => ['nullable', 'string', 'max:100'],
            'meal_preference' => ['nullable', 'string', 'max:100'],
            'dietary_requirements' => ['nullable', 'string', 'max:225'],
            'attendees' => ['nullable', 'array', 'max:2'],
            'attendees.*.name' => ['required_with:attendees.*.email', 'nullable', 'string', 'max:225'],
            'attendees.*.email' => ['nullable', 'email', 'max:225'],
            // PDPA: explicit, recorded consent before personal data is stored.
            'consent' => ['accepted'],
        ]);

        // The price always comes from the database, never from the browser.
        $fee = FeeCategory::where('conference_id', $conference->id)->findOrFail($data['fee_category_id']);
        if ($fee->member_only && ! $request->user()?->isActive()) {
            throw ValidationException::withMessages(['fee_category_id' => 'This category is for active members. Please log in.']);
        }

        $hash = PiiIndex::hash($data['nric_passport']);
        if ($hash && Registration::where('conference_id', $conference->id)->where('nric_hash', $hash)->exists()) {
            throw ValidationException::withMessages([
                'nric_passport' => 'A registration with this NRIC/passport already exists for this conference. Please contact the secretariat.',
            ]);
        }

        try {
            [$registration, $payment] = DB::transaction(function () use ($data, $conference, $fee, $request) {
                $registration = Registration::create([
                    'conference_id' => $conference->id,
                    'user_id' => $request->user()?->id,
                    'fee_category_id' => $fee->id,
                    'amount_cents' => $fee->amount_cents,
                    'status' => $fee->amount_cents === 0 ? 'paid' : 'pending',
                ] + collect($data)->except(['attendees', 'consent', 'fee_category_id'])->all());

                foreach (array_values(array_filter($data['attendees'] ?? [], fn ($a) => filled($a['name'] ?? null))) as $i => $a) {
                    $registration->attendees()->create(['name' => $a['name'], 'email' => $a['email'] ?? null, 'sort_order' => $i + 1]);
                }

                Consent::create([
                    'user_id' => $request->user()?->id, 'registration_id' => $registration->id, 'purpose' => 'conference',
                    'policy_version' => config('app.privacy_policy_version'), 'granted_at' => now(), 'ip' => $request->ip(),
                ]);

                $payment = $fee->amount_cents > 0
                    ? $registration->payments()->create([
                        'user_id' => $request->user()?->id, 'provider' => 'billplz',
                        'amount_cents' => $fee->amount_cents, 'status' => Payment::PENDING,
                    ])
                    : null;

                return [$registration, $payment];
            });
        } catch (UniqueConstraintViolationException) {
            // Lost a race with an identical submission.
            throw ValidationException::withMessages(['nric_passport' => 'This registration already exists. Please contact the secretariat.']);
        }

        if (! $payment) {
            return to_route('conference.registration.done', ['registration' => $registration->id])->with('free', true);
        }

        try {
            $bill = $billplz->createBill(
                name: $registration->full_name,
                email: $registration->email,
                amountCents: $fee->amount_cents,
                description: "{$conference->name} registration ({$fee->name})",
                reference: (string) $payment->uuid,
                callbackUrl: route('billplz.callback'),
                redirectUrl: route('conference.registration.thanks', ['payment' => $payment->uuid]),
            );
        } catch (\Throwable $e) {
            Log::error('billplz.create_failed', ['payment' => $payment->uuid, 'error' => $e::class]); // no personal data
            // Compensate so the person can simply try again (otherwise the NRIC duplicate check would block them).
            DB::transaction(function () use ($registration, $payment) {
                $payment->delete();
                Consent::where('registration_id', $registration->id)->delete();
                $registration->delete();
            });
            throw ValidationException::withMessages(['payment' => 'We could not start the payment. Nothing was charged. Please try again in a few minutes.']);
        }

        $payment->update(['provider_bill_id' => $bill['id']]);

        return Inertia::location($bill['url']); // full redirect to Billplz's hosted page
    }

    /** Where Billplz sends the browser back. Shows the status from OUR database (the callback is the source of truth). */
    public function thanks(Payment $payment)
    {
        $registration = $payment->payable;
        abort_unless($registration instanceof Registration, 404);

        return Inertia::render('Public/ConferenceThanks', [
            'status' => $payment->status,
            'conference' => $registration->conference->name,
            'reference' => $payment->uuid,
        ]);
    }

    public function done(Request $request, Registration $registration)
    {
        abort_unless($request->session()->get('free') && $registration->amount_cents === 0, 404);

        return Inertia::render('Public/ConferenceThanks', [
            'status' => 'paid', 'conference' => $registration->conference->name, 'reference' => (string) $registration->id,
        ]);
    }
}
