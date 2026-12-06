<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** HMAC blind index of the phone number, so people can be matched across datasets without decrypting rows. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_profiles', fn (Blueprint $t) => $t->char('mobile_hash', 64)->nullable()->index());
        Schema::table('registrations', fn (Blueprint $t) => $t->char('phone_hash', 64)->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('member_profiles', fn (Blueprint $t) => $t->dropColumn('mobile_hash'));
        Schema::table('registrations', fn (Blueprint $t) => $t->dropColumn('phone_hash'));
    }
};
