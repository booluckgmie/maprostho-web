<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    /** @use HasFactory<\Database\Factories\PaymentFactory> */
    use HasFactory;

    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const FAILED = 'failed';
    public const REFUNDED = 'refunded';

    protected $guarded = ['id', 'uuid'];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'paid_at' => 'datetime',
            'callback_verified_at' => 'datetime',
            'callback_payload' => 'encrypted:array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $payment) {
            $payment->uuid ??= (string) \Illuminate\Support\Str::uuid();
        });
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payable(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }

    public function receipts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PaymentReceipt::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    /** Amount in ringgit as a string, e.g. 12050 -> "120.50". */
    public function amountFormatted(): ?string
    {
        return $this->amount_cents === null ? null : number_format($this->amount_cents / 100, 2, '.', '');
    }
}
