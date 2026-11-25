<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Security controls used by the Super Admin panel. A block is separate
     * from `is_active` (an HR decision): it records who blocked the account,
     * why and optionally until when. `sessions_revoked_at` ends every session
     * that started before it (force logout), whatever the session driver.
     * All columns are nullable, so existing accounts are unaffected.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable()->after('last_login_ip');
            $table->timestamp('blocked_until')->nullable()->after('blocked_at');
            $table->string('blocked_reason', 255)->nullable()->after('blocked_until');
            $table->foreignId('blocked_by')->nullable()->after('blocked_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('sessions_revoked_at')->nullable()->after('blocked_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('blocked_by');
            $table->dropColumn(['blocked_at', 'blocked_until', 'blocked_reason', 'sessions_revoked_at']);
        });
    }
};
