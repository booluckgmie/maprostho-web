<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conferences', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('year')->index();
            $table->string('name');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('venue')->nullable();
            $table->string('status', 20)->default('draft'); // draft|open|closed
            $table->timestamp('registration_closes_at')->nullable();
            $table->timestamps();
        });

        Schema::create('fee_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conference_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('amount_cents');
            $table->boolean('member_only')->default(false);
            $table->timestamps();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conference_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 50)->nullable();
            $table->string('full_name');
            $table->text('nric_passport')->nullable(); // encrypted
            $table->char('nric_hash', 64)->nullable(); // HMAC blind index
            $table->string('email');
            $table->text('phone')->nullable(); // encrypted
            $table->string('institution')->nullable();
            $table->text('practice_address')->nullable(); // encrypted
            $table->string('mdc_registration')->nullable();
            $table->foreignId('fee_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount_cents')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending|paid|cancelled
            $table->string('participant_type')->nullable();
            $table->string('meal_preference')->nullable();
            $table->string('dietary_requirements')->nullable();
            $table->string('supporting_document_path')->nullable(); // private disk
            $table->string('legacy_source', 60)->nullable()->unique();
            $table->timestamps();
            $table->unique(['conference_id', 'nric_hash']);
        });

        Schema::create('registration_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_attendees');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('fee_categories');
        Schema::dropIfExists('conferences');
    }
};
