<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_replacements', function (Blueprint $table): void {
            $table->id();
            $table->string('replacement_number', 40)->unique();
            $table->foreignId('work_order_id')->constrained('work_orders')->restrictOnDelete();
            $table->foreignId('old_asset_id')->constrained('assets')->restrictOnDelete();
            $table->foreignId('new_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignId('requested_item_id')->constrained('items')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->text('reason');
            $table->text('diagnosis');
            $table->string('device_condition', 100)->nullable();
            $table->string('operational_impact', 100)->nullable();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 40)->default('pending_approval'); // pending_approval, approved, rejected, stock_issued, installed, cancelled
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamp('installed_at')->nullable();
            $table->foreignId('installed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('old_device_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('old_device_disposition', 50)->nullable(); // awaiting_inspection, repair_approved, in_repair, returned_to_stock, disposal_approved, disposed
            $table->foreignId('disposition_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disposition_approved_at')->nullable();
            $table->text('disposition_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['work_order_id', 'status']);
            $table->index(['old_asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_replacements');
    }
};
