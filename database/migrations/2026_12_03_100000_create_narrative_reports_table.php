<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ✅ Narrative report: what happened during an approved facility reservation.
 *    One report per reservation, written by the faculty member who booked it,
 *    noted (or returned for revision) by their Program Head, seen by the Admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('narrative_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->unique()->constrained('requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();

            $table->string('title');
            $table->text('narrative');
            $table->unsignedInteger('attendees')->nullable();
            $table->string('facility_condition', 20)->default('good'); // good | minor | damaged
            $table->text('condition_notes')->nullable();
            $table->text('remarks')->nullable();
            $table->json('photos')->nullable();

            // submitted → noted, or returned (needs revision) → submitted again
            $table->string('status', 20)->default('submitted');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_remarks')->nullable();

            $table->timestamps();

            $table->index(['department_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('narrative_reports');
    }
};
