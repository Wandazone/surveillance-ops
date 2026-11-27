<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table): void {
            $table->foreignId('asset_id')->nullable()->after('location_id')->constrained('assets')->nullOnDelete();
            $table->foreignId('ticket_id')->nullable()->after('incident_id')->constrained('technician_tickets')->nullOnDelete();
            $table->foreignId('pm_schedule_id')->nullable()->after('ticket_id')->constrained('pm_schedules')->nullOnDelete();
            $table->foreignId('source_work_order_id')->nullable()->after('pm_schedule_id')->constrained('work_orders')->nullOnDelete();
            $table->date('scheduled_date')->nullable()->after('source_work_order_id');
            $table->date('due_date')->nullable()->after('scheduled_date');
            $table->string('scheduled_period_key', 60)->nullable()->after('due_date');
            $table->timestamp('started_at')->nullable()->after('scheduled_period_key');
            $table->text('diagnosis')->nullable()->after('description');
            $table->text('root_cause')->nullable()->after('diagnosis');
            $table->text('action_taken')->nullable()->after('root_cause');
            $table->text('test_results')->nullable()->after('action_taken');
            $table->string('final_condition', 50)->nullable()->after('test_results');
            $table->text('parts_used')->nullable()->after('final_condition');
            $table->timestamp('waiting_parts_at')->nullable()->after('parts_used');

            $table->index(['asset_id', 'status']);
            $table->index(['pm_schedule_id', 'scheduled_period_key']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table): void {
            $table->dropForeign(['asset_id']);
            $table->dropForeign(['ticket_id']);
            $table->dropForeign(['pm_schedule_id']);
            $table->dropForeign(['source_work_order_id']);

            $table->dropColumn([
                'asset_id',
                'ticket_id',
                'pm_schedule_id',
                'source_work_order_id',
                'scheduled_date',
                'due_date',
                'scheduled_period_key',
                'started_at',
                'diagnosis',
                'root_cause',
                'action_taken',
                'test_results',
                'final_condition',
                'parts_used',
                'waiting_parts_at',
            ]);
        });
    }
};
