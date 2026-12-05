<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conference extends Model
{
    /** @use HasFactory<\Database\Factories\ConferenceFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'registration_closes_at' => 'datetime'];
    }

    public function feeCategories(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FeeCategory::class);
    }

    public function registrations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open'
            && ($this->registration_closes_at === null || $this->registration_closes_at->isFuture());
    }
}
