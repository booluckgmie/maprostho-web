<?php

namespace App\Services;

use App\Models\MemberProfile;
use App\Models\Registration;
use App\Models\User;
use App\Support\PiiIndex;

/**
 * Links records that came in before an account existed (conference registrations) to the member they belong to.
 * Match order: e-mail, then NRIC blind index, then phone blind index. A link is made only when exactly ONE
 * member matches; ambiguous matches are counted and left alone for a person to decide. Reports counts only.
 */
class PersonLinker
{
    /** @return array{checked:int, linked:int, by_email:int, by_nric:int, by_phone:int, ambiguous:int, unmatched:int} */
    public function linkRegistrations(bool $commit = false): array
    {
        $r = ['checked' => 0, 'linked' => 0, 'by_email' => 0, 'by_nric' => 0, 'by_phone' => 0, 'ambiguous' => 0, 'unmatched' => 0];

        Registration::whereNull('user_id')->orderBy('id')->each(function (Registration $reg) use (&$r, $commit) {
            $r['checked']++;
            $found = null;

            foreach (['by_email' => $this->byEmail($reg), 'by_nric' => $this->byProfile('nric_hash', $reg->nric_hash), 'by_phone' => $this->byProfile('mobile_hash', $reg->phone_hash)] as $how => $ids) {
                if (count($ids) > 1) {
                    $r['ambiguous']++;

                    return;
                }
                if (count($ids) === 1) {
                    $found = [$how, $ids[0]];
                    break;
                }
            }

            if (! $found) {
                $r['unmatched']++;

                return;
            }

            $r[$found[0]]++;
            $r['linked']++;
            if ($commit) {
                $reg->forceFill(['user_id' => $found[1]])->saveQuietly();
            }
        });

        return $r;
    }

    /** Fill missing blind indexes on rows imported before the phone index existed. */
    public function backfillIndexes(): int
    {
        $n = 0;
        MemberProfile::whereNull('mobile_hash')->each(function (MemberProfile $p) use (&$n) { $p->save() && $n++; });
        Registration::whereNull('phone_hash')->each(function (Registration $g) use (&$n) { $g->save() && $n++; });

        return $n;
    }

    /** @return list<int> */
    private function byEmail(Registration $reg): array
    {
        $email = strtolower(trim((string) $reg->email));

        return $email === '' ? [] : User::whereRaw('lower(email) = ?', [$email])->limit(2)->pluck('id')->all();
    }

    /** @return list<int> */
    private function byProfile(string $column, ?string $hash): array
    {
        return $hash === null ? [] : MemberProfile::where($column, $hash)->limit(2)->pluck('user_id')->all();
    }
}
