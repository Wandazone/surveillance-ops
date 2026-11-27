<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operator_readiness_checks', function (Blueprint $table): void {
            $table->id();
            $table->string('check_number', 40)->nullable()->unique();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->date('shift_date');
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->timestamp('checked_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['shift_id', 'shift_date']);
            $table->index(['operator_id', 'checked_at']);
        });

        Schema::create('operator_readiness_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('readiness_check_id')->constrained('operator_readiness_checks')->cascadeOnDelete();
            $table->string('item_key', 40); // room_temperature, radio_devices, monitors, camera_views
            $table->string('status', 20); // normal, problem, unable_to_check
            $table->text('issue_details')->nullable();
            $table->text('action_taken')->nullable();
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->foreignId('incident_id')->nullable()->constrained('incidents')->nullOnDelete();
            $table->string('verification_status', 30)->default('normal'); // normal, pending_verification, verified
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('verification_notes')->nullable();
            $table->timestamps();

            $table->index(['item_key', 'status']);
            $table->index(['work_order_id']);
            $table->index(['verification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operator_readiness_items');
        Schema::dropIfExists('operator_readiness_checks');
    }
};
