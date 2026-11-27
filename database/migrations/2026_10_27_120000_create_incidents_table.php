<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table): void {
            $table->id();
            // Filled from the primary key inside the creating transaction.
            $table->string('incident_number', 40)->nullable()->unique();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->date('shift_date');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->string('incident_type', 40);
            $table->string('severity', 20);
            $table->string('status', 30)->default('open');
            // Free-text equipment identifier (camera ID / IP / NVR) until an assets table exists.
            $table->string('equipment_reference', 120)->nullable();
            $table->string('title', 200);
            $table->text('description');
            $table->text('resolution_notes')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'occurred_at']);
            $table->index(['shift_id', 'shift_date']);
            $table->index(['incident_type', 'occurred_at']);
            $table->index(['location_id', 'occurred_at']);
        });

        // Append-only activity trail. No update/delete paths exist in the application.
        Schema::create('incident_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['incident_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_events');
        Schema::dropIfExists('incidents');
    }
};
