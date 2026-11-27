<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrated_handovers', function (Blueprint $table): void {
            $table->id();
            $table->string('handover_number', 40)->nullable()->unique();
            $table->date('shift_date');
            $table->foreignId('current_schedule_id')->unique()->constrained('shift_schedules')->restrictOnDelete();
            $table->foreignId('previous_schedule_id')->nullable()->constrained('shift_schedules')->nullOnDelete();
            $table->foreignId('next_schedule_id')->nullable()->constrained('shift_schedules')->nullOnDelete();
            $table->foreignId('current_team_id')->constrained('shift_teams')->restrictOnDelete();
            $table->foreignId('current_officer_id')->constrained('shift_officers')->restrictOnDelete();
            $table->foreignId('previous_team_id')->nullable()->constrained('shift_teams')->nullOnDelete();
            $table->foreignId('previous_officer_id')->nullable()->constrained('shift_officers')->nullOnDelete();
            $table->foreignId('next_team_id')->nullable()->constrained('shift_teams')->nullOnDelete();
            $table->foreignId('next_officer_id')->nullable()->constrained('shift_officers')->nullOnDelete();
            $table->dateTime('scheduled_take_time');
            $table->dateTime('actual_take_time')->nullable();
            $table->string('status', 30)->default('draft');
            $table->text('notes')->nullable();
            $table->text('outstanding_notes')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shift_date', 'status']);
            $table->index(['scheduled_take_time', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integrated_handovers');
    }
};
