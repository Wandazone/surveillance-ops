<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table): void {
            $table->id();
            $table->string('asset_tag', 60)->unique();
            $table->string('name', 150);
            $table->string('equipment_type', 40); // camera, switch, radio, monitor, adapter, server, other
            $table->string('serial_number', 100)->nullable()->index();
            $table->string('model_number', 100)->nullable();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('status', 40)->default('operational'); // operational, degraded, under_maintenance, damaged, disposed
            $table->date('installed_at')->nullable();
            $table->date('warranty_until')->nullable();
            $table->foreignId('replaced_by_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['equipment_type', 'status']);
            $table->index(['location_id', 'status']);
        });

        Schema::create('asset_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 50); // status_change, location_change, maintenance_performed, replacement, disposal
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['asset_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_logs');
        Schema::dropIfExists('assets');
    }
};
