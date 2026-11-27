<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table): void {
            $table->string('footage_availability', 30)->default('unavailable')->after('resolution_notes');
            $table->string('footage_storage_location', 255)->nullable()->after('footage_availability');
            $table->string('footage_reference', 255)->nullable()->after('footage_storage_location');
            $table->string('footage_time_range', 255)->nullable()->after('footage_reference');
            $table->timestamp('supervisor_verified_at')->nullable()->after('closed_at');
            $table->foreignId('supervisor_verified_by')->nullable()->after('supervisor_verified_at')->constrained('users')->nullOnDelete();
        });

        Schema::create('incident_stakeholders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->string('department', 100);
            $table->string('department_description', 255)->nullable();
            $table->string('pic_name', 150)->nullable();
            $table->string('pic_contact', 150)->nullable();
            $table->string('status', 40)->default('not_contacted');
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('action_summary')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('attachment_url', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['incident_id', 'status']);
            $table->index(['department']);
        });

        Schema::create('incident_stakeholder_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incident_stakeholder_id')->constrained('incident_stakeholders')->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->text('action_taken')->nullable();
            $table->text('notes')->nullable();
            $table->string('pic_name', 150)->nullable();
            $table->string('pic_contact', 150)->nullable();
            $table->string('attachment_url', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['incident_stakeholder_id', 'created_at']);
            $table->index(['incident_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_stakeholder_updates');
        Schema::dropIfExists('incident_stakeholders');

        Schema::table('incidents', function (Blueprint $table): void {
            $table->dropForeign(['supervisor_verified_by']);
            $table->dropColumn([
                'footage_availability',
                'footage_storage_location',
                'footage_reference',
                'footage_time_range',
                'supervisor_verified_at',
                'supervisor_verified_by',
            ]);
        });
    }
};
