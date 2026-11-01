<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Links a task to the project it belongs to and records when work was
     * planned to start and when it was completed. Nullable, so existing tasks
     * stay valid.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->date('start_date')->nullable()->after('status');
            $table->timestamp('completed_at')->nullable()->after('submitted_at');

            $table->index(['project_id', 'status']);
            $table->index(['created_by', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['created_by', 'status']);
            $table->dropIndex(['project_id', 'status']);
            $table->dropConstrainedForeignId('project_id');
            $table->dropColumn(['start_date', 'completed_at']);
        });
    }
};
