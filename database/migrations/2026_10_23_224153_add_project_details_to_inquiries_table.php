<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Details collected by the "Start a project" form. They are nullable
     * because general contact enquiries do not ask for them.
     */
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('budget', 20)->nullable()->after('project_type');
            $table->date('expected_start_date')->nullable()->after('budget');
            $table->string('preferred_contact_method', 10)->nullable()->after('expected_start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn(['budget', 'expected_start_date', 'preferred_contact_method']);
        });
    }
};
