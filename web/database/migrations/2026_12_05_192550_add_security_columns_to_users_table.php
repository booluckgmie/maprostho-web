<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // pending = registered, awaiting admin approval; lapsed = membership expired
            $table->string('status', 20)->default('pending')->after('password')->index();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->unsignedSmallInteger('failed_login_count')->default(0);
            $table->timestamp('locked_until')->nullable();
            // set for accounts whose legacy password cannot be trusted (see importer)
            $table->boolean('must_reset_password')->default(false);
            $table->unsignedBigInteger('legacy_user_id')->nullable()->unique();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'status', 'last_login_at', 'last_login_ip', 'failed_login_count',
                'locked_until', 'must_reset_password', 'legacy_user_id', 'deleted_at',
            ]);
        });
    }
};
