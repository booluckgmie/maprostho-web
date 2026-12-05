<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationAttendee extends Model
{
    /** @use HasFactory<\Database\Factories\RegistrationAttendeeFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    public function registration(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
