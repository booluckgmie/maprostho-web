<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Services\Billplz\BillplzSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Server-to-server Billplz webhook. Also mounted at the legacy URLs
 * (/auth/callback.php, /admin/callback.php, /agm2025/callback.php) so bills created
 * before cutover still complete. Idempotent on bill id; amount must match.
 */
class BillplzCallbackController extends Controller
{
    public function __invoke(Request $request)
    {
        // Verify against the RAW body. $request->post() has already been through Laravel's TrimStrings /
        // ConvertEmptyStringsToNull, which would change values (e.g. a name with trailing space) and break the signature.
        $raw = (string) $request->getContent();
        if ($raw !== '') {
            parse_str($raw, $data);
        } else {
            $data = $request->post();
        }

        if (! BillplzSignature::verify($data, $data['x_signature'] ?? null, (string) config('services.billplz.x_signature_key'))) {
            return response('invalid signature', 403);
        }

        $billId = (string) ($data['id'] ?? '');
        $paid = ($data['paid'] ?? 'false') === 'true';

        $result = DB::transaction(function () use ($billId, $paid, $data) {
            $payment = Payment::where('provider_bill_id', $billId)->lockForUpdate()->first();

            if (! $payment) {
                // Genuine signed callback for a bill we have no record of (e.g. created before cutover).
                \Illuminate\Support\Facades\Log::warning('billplz.unknown_bill', ['bill_id' => $billId, 'paid' => $paid]);

                return 'unknown';
            }
            if ($payment->isPaid()) {
                return 'duplicate'; // idempotent: Billplz retries and redirect/callback race
            }
            if ($paid && $payment->amount_cents !== null && (int) ($data['paid_amount'] ?? -1) !== (int) $payment->amount_cents) {
                $payment->update(['status' => Payment::FAILED, 'callback_verified_at' => now(), 'callback_payload' => $data]);
                AuditLog::record('payment.amount_mismatch', $payment, ['amount_cents']);

                return 'mismatch';
            }

            $payment->update([
                'status' => $paid ? Payment::PAID : Payment::FAILED,
                'paid_at' => $paid ? now() : null,
                'callback_verified_at' => now(),
                'callback_payload' => $data,
            ]);
            AuditLog::record($paid ? 'payment.paid' : 'payment.failed', $payment, ['status']);

            if ($paid && $payment->payable instanceof \App\Models\Registration) {
                $payment->payable->update(['status' => 'paid']);
            }

            return $paid ? 'paid' : 'failed';
        });

        // Always 200 for a genuine signed callback so Billplz stops retrying.
        return response($result, 200);
    }
}
