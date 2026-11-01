<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Turns the portfolio `projects` table into the company's project
     * register as well: who is responsible for a project, its schedule and
     * its budget. Every column is nullable, so existing rows stay valid.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->after('engineer')->constrained('users')->nullOnDelete();
            $table->date('start_date')->nullable()->after('manager_id');
            $table->date('due_date')->nullable()->after('start_date');
            $table->decimal('budget', 15, 2)->nullable()->after('due_date');

            $table->index(['manager_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['manager_id', 'status']);
            $table->dropConstrainedForeignId('manager_id');
            $table->dropColumn(['start_date', 'due_date', 'budget']);
        });
    }
};
