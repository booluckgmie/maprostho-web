<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\PiiIndex;
use Illuminate\Http\Request;

/**
 * Replacement for legacy /api/check_membership.php (same path, same JSON keys; called by the
 * conference site). Hardened vs the legacy script: exact NRIC or exact e-mail only (no partial or
 * name search = no enumeration), NRIC masked in the response, throttled, CORS limited to config.
 */
class MembershipCheckController extends Controller
{
    private const CONFERENCE_DATE = '2026-07-10';

    public function __invoke(Request $request)
    {
        $ic = trim((string) $request->input('ic', ''));
        $email = trim((string) $request->input('email', ''));

        $user = null;
        $method = null;

        if ($ic !== '' && PiiIndex::normalize($ic) !== '') {
            $profile = MemberProfile::where('nric_hash', PiiIndex::hash(PiiIndex::normalize($ic)))->first();
            $user = $profile?->user;
            $method = 'IC Number';
        }
        if (! $user && $email !== '') {
            $user = User::where('email', $email)->first();
            $method = 'Email (exact match)';
        }

        $membership = $user?->memberships()->orderByDesc('period_end')->first();

        if (! $user || ! $membership) {
            return response()->json([
                'found' => false,
                'source' => null,
                'message' => 'No member found with provided IC or Email',
            ]);
        }

        $end = $membership->period_end;

        return response()->json([
            'found' => true,
            'source' => 'MAP',
            'search_method' => $method,
            'ic' => PiiIndex::mask($user->profile?->nric),
            'name' => $user->name,
            'email' => $user->email,
            'status' => $user->status,
            'renewaldate' => $end->toDateString(),
            'expiry_date' => $end->format('d M Y'),
            'is_expired' => $end->lt(\Illuminate\Support\Carbon::parse(self::CONFERENCE_DATE)),
        ]);
    }
}
