<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    /** @use HasFactory<\Database\Factories\RegistrationFactory> */
    use HasFactory;

    protected $guarded = ['id', 'nric_hash', 'phone_hash'];

    protected function casts(): array
    {
        return [
            'nric_passport' => 'encrypted',
            'phone' => 'encrypted',
            'practice_address' => 'encrypted',
            'amount_cents' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $registration) {
            $registration->nric_hash = \App\Support\PiiIndex::hash($registration->nric_passport);
            $registration->phone_hash = \App\Support\PiiIndex::hashPhone($registration->phone);
        });
    }

    public function conference(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Conference::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function feeCategory(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(FeeCategory::class);
    }

    public function attendees(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RegistrationAttendee::class)->orderBy('sort_order');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function maskedNric(): ?string
    {
        return \App\Support\PiiIndex::maskIdentifier($this->nric_passport);
    }
}
