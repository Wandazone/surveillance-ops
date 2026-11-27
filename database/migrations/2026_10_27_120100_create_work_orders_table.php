<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('wo_number', 40)->nullable()->unique();
            $table->string('type', 10)->default('CM');
            $table->string('status', 30)->default('submitted');
            $table->string('priority', 20);
            $table->string('title', 200);
            $table->text('description');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            // Unique: one incident escalates to at most one CM work order (duplicate-escalation guard).
            $table->foreignId('incident_id')->nullable()->unique()->constrained('incidents')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['assigned_to', 'status']);
            $table->index(['priority', 'status']);
        });

        Schema::create('work_order_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['work_order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_events');
        Schema::dropIfExists('work_orders');
    }
};
