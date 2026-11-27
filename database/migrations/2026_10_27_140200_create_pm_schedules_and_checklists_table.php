<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('equipment_type', 40); // camera, switch, radio, monitor, adapter, server, other
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('frequency', 30); // daily, weekly, monthly, quarterly, annual
            $table->date('start_date');
            $table->date('due_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedInteger('estimated_duration_minutes')->default(60);
            $table->text('instructions')->nullable();
            $table->json('checklist_template')->nullable(); // list of items with description, is_mandatory, requires_measurement, measurement_unit
            $table->string('status', 30)->default('active'); // active, paused, retired
            $table->string('last_generated_period', 50)->nullable(); // e.g. "2026-10", "2026-W43"
            $table->timestamp('last_generated_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'frequency']);
            $table->index(['equipment_type', 'status']);
        });

        Schema::create('pm_work_order_checklists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->string('task_key', 60);
            $table->string('task_description', 255);
            $table->boolean('is_mandatory')->default(true);
            $table->boolean('requires_measurement')->default(false);
            $table->string('measurement_unit', 30)->nullable();
            $table->string('measurement_value', 100)->nullable();
            $table->boolean('is_passed')->nullable(); // true = pass, false = fail/issue, null = pending
            $table->text('technician_notes')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['work_order_id', 'is_passed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_work_order_checklists');
        Schema::dropIfExists('pm_schedules');
    }
};
