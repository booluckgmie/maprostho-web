<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // what is being paid for: Membership or Registration
            $table->nullableMorphs('payable');
            $table->string('provider', 20)->default('billplz'); // billplz | manual
            $table->string('provider_bill_id', 64)->nullable()->unique();
            $table->unsignedInteger('amount_cents')->nullable(); // null only for legacy rows with unknown amount
            $table->char('currency', 3)->default('MYR');
            $table->string('status', 20)->default('pending')->index(); // pending|paid|failed|refunded
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('callback_verified_at')->nullable();
            $table->text('callback_payload')->nullable(); // encrypted JSON
            $table->string('legacy_source', 60)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('file_path'); // private disk only
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_status', 20)->default('submitted')->index(); // submitted|approved|rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipts');
        Schema::dropIfExists('payments');
    }
};
