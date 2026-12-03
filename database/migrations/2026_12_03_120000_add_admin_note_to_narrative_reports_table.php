<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ✅ The Admin also notes a narrative report (after the Program Head) —
 *    their name fills the "Received by" line on the printout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('narrative_reports', function (Blueprint $table) {
            $table->foreignId('admin_noted_by')->nullable()->after('review_remarks')->constrained('users')->nullOnDelete();
            $table->timestamp('admin_noted_at')->nullable()->after('admin_noted_by');
        });
    }

    public function down(): void
    {
        Schema::table('narrative_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_noted_by');
            $table->dropColumn('admin_noted_at');
        });
    }
};
