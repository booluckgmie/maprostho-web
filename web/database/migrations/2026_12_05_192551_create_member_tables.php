<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('title', 50)->nullable();
            $table->string('full_name');
            $table->string('sex', 20)->nullable();
            $table->string('organization')->nullable();
            $table->string('practice')->nullable();
            $table->string('member_type', 50)->nullable();
            $table->string('mdc_no', 20)->nullable();
            // encrypted at rest (Laravel `encrypted` cast) -> ciphertext is long, so TEXT
            $table->text('nric')->nullable();
            $table->char('nric_hash', 64)->nullable()->unique(); // HMAC blind index
            $table->text('mobile')->nullable();
            $table->text('office_tel')->nullable();
            $table->text('fax')->nullable();
            $table->text('address_line1')->nullable();
            $table->text('address_line2')->nullable();
            $table->char('postcode', 5)->nullable(); // string: keeps leading zero
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->date('joined_on')->nullable();
            $table->date('renewal_due_on')->nullable()->index();
            $table->string('avatar_path')->nullable();
            $table->text('legacy_json')->nullable(); // encrypted, unmapped legacy values
            $table->timestamps();
        });

        Schema::create('qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_profile_id')->constrained()->cascadeOnDelete();
            $table->string('certificate')->nullable();
            $table->string('university')->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 20)->default('active')->index(); // active|expired|cancelled
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'period_end']);
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('registration_id')->nullable()->index();
            $table->string('purpose', 30); // membership|conference|marketing
            $table->string('policy_version', 20);
            $table->timestamp('granted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('qualifications');
        Schema::dropIfExists('member_profiles');
    }
};
