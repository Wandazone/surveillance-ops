<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_schedules', function (Blueprint $table): void {
            $table->id();
            $table->date('shift_date');
            $table->foreignId('shift_team_id')->constrained('shift_teams')->restrictOnDelete();
            $table->foreignId('shift_officer_id')->constrained('shift_officers')->restrictOnDelete();
            $table->dateTime('scheduled_take_time');
            $table->dateTime('scheduled_end_time');
            $table->dateTime('actual_take_time')->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['shift_date', 'scheduled_take_time', 'shift_team_id']);
            $table->index(['shift_date', 'status']);
            $table->index(['scheduled_take_time', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_schedules');
    }
};
