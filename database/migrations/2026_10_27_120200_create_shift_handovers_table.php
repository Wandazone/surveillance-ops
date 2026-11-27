<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_handovers', function (Blueprint $table): void {
            $table->id();
            $table->string('handover_number', 40)->nullable()->unique();
            $table->foreignId('from_shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('to_shift_id')->constrained('shifts')->restrictOnDelete();
            // Business date on which the outgoing shift started.
            $table->date('shift_date');
            $table->foreignId('outgoing_operator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('incoming_operator_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->json('checklist')->nullable();
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();

            $table->index(['from_shift_id', 'shift_date', 'status']);
            $table->index(['status', 'created_at']);
        });

        // Frozen snapshot of incidents that were still open at submission time.
        Schema::create('shift_handover_incidents', function (Blueprint $table): void {
            $table->foreignId('shift_handover_id')->constrained('shift_handovers')->restrictOnDelete();
            $table->foreignId('incident_id')->constrained('incidents')->restrictOnDelete();
            $table->string('status_snapshot', 30);
            $table->string('severity_snapshot', 20);

            $table->primary(['shift_handover_id', 'incident_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_handover_incidents');
        Schema::dropIfExists('shift_handovers');
    }
};
