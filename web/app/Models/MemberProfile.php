<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberProfile extends Model
{
    /** @use HasFactory<\Database\Factories\MemberProfileFactory> */
    use HasFactory;

    protected $guarded = ['id', 'user_id', 'nric_hash', 'mobile_hash'];

    protected function casts(): array
    {
        return [
            // PII encrypted at rest (APP_KEY)
            'nric' => 'encrypted',
            'mobile' => 'encrypted',
            'office_tel' => 'encrypted',
            'fax' => 'encrypted',
            'address_line1' => 'encrypted',
            'address_line2' => 'encrypted',
            'legacy_json' => 'encrypted:array',
            'joined_on' => 'date',
            'renewal_due_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Blind index is ALWAYS derived from the stored NRIC, so it cannot drift from it.
        static::saving(function (self $profile) {
            $profile->nric_hash = \App\Support\PiiIndex::hash($profile->nric);
            $profile->mobile_hash = \App\Support\PiiIndex::hashPhone($profile->mobile);
        });
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function qualifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Qualification::class)->orderBy('sort_order');
    }

    /** NRIC for display: masked unless the caller was authorised to reveal it. */
    public function maskedNric(): ?string
    {
        return \App\Support\PiiIndex::maskIdentifier($this->nric);
    }

    public function maskedMobile(): ?string
    {
        return \App\Support\PiiIndex::mask($this->mobile);
    }
}
