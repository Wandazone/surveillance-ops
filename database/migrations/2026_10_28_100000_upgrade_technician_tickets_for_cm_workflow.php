<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technician_tickets', function (Blueprint $table): void {
            $table->string('source_type', 40)->default('OPERATOR_COMPLAINT')->after('ticket_number'); // OPERATOR_COMPLAINT, SHIFT_CHECKLIST
            $table->foreignId('readiness_check_id')->nullable()->after('incident_id')->constrained('operator_readiness_checks')->nullOnDelete();
            $table->foreignId('readiness_item_id')->nullable()->after('readiness_check_id')->constrained('operator_readiness_items')->nullOnDelete();

            $table->timestamp('started_at')->nullable()->after('assigned_to');
            $table->string('pending_reason', 100)->nullable()->after('status');
            $table->text('pending_description')->nullable()->after('pending_reason');
            $table->text('required_follow_up_action')->nullable()->after('pending_description');
            $table->date('expected_follow_up_date')->nullable()->after('required_follow_up_action');
            $table->timestamp('pending_at')->nullable()->after('expected_follow_up_date');
            $table->foreignId('pending_by')->nullable()->after('pending_at')->constrained('users')->nullOnDelete();

            $table->text('diagnosis')->nullable()->after('pending_by');
            $table->text('root_cause')->nullable()->after('diagnosis');
            $table->text('action_taken')->nullable()->after('root_cause');
            $table->string('evidence_before_url')->nullable()->after('action_taken');
            $table->string('evidence_after_url')->nullable()->after('evidence_before_url');
            $table->text('spare_parts_used')->nullable()->after('evidence_after_url');
            $table->text('recommendations')->nullable()->after('spare_parts_used');

            $table->timestamp('reopened_at')->nullable()->after('closed_by');
            $table->foreignId('reopened_by')->nullable()->after('reopened_at')->constrained('users')->nullOnDelete();
            $table->text('reopen_reason')->nullable()->after('reopened_by');

            $table->softDeletes()->after('updated_at');
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            $table->text('delete_reason')->nullable()->after('deleted_by');

            $table->index(['source_type', 'status']);
            $table->index(['readiness_check_id']);
        });

        Schema::table('ticket_events', function (Blueprint $table): void {
            $table->json('metadata')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_events', function (Blueprint $table): void {
            $table->dropColumn('metadata');
        });

        Schema::table('technician_tickets', function (Blueprint $table): void {
            $table->dropForeign(['readiness_check_id']);
            $table->dropForeign(['readiness_item_id']);
            $table->dropForeign(['pending_by']);
            $table->dropForeign(['reopened_by']);
            $table->dropForeign(['deleted_by']);

            $table->dropColumn([
                'source_type',
                'readiness_check_id',
                'readiness_item_id',
                'started_at',
                'pending_reason',
                'pending_description',
                'required_follow_up_action',
                'expected_follow_up_date',
                'pending_at',
                'pending_by',
                'diagnosis',
                'root_cause',
                'action_taken',
                'evidence_before_url',
                'evidence_after_url',
                'spare_parts_used',
                'recommendations',
                'reopened_at',
                'reopened_by',
                'reopen_reason',
                'deleted_at',
                'deleted_by',
                'delete_reason',
            ]);
        });
    }
};
