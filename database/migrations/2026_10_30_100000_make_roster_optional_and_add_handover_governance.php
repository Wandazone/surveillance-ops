<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Revise the HandOver Shift flow so a shift handover no longer depends on a
     * planned roster row, and add supervisor correction/deletion governance.
     *
     * Non-destructive: no column or table is dropped and no historical row is
     * rewritten. Roster columns become nullable so existing roster-backed
     * handovers keep working while field-driven handovers can be recorded.
     */
    public function up(): void
    {
        Schema::table('integrated_handovers', function (Blueprint $table): void {
            // Roster/schedule references become optional context, not a prerequisite.
            $table->unsignedBigInteger('current_schedule_id')->nullable()->change();
            $table->dateTime('scheduled_take_time')->nullable()->change();

            // Explicit link to the handover that was taken over from.
            $table->foreignId('previous_handover_id')
                ->nullable()
                ->after('current_schedule_id')
                ->constrained('integrated_handovers')
                ->nullOnDelete();

            // Recorded when the selected team differs from the officer's home team.
            $table->boolean('team_assignment_mismatch')
                ->default(false)
                ->after('next_officer_id');

            // Operational duty is owned by exactly one team/officer at a time.
            // NULL means the handover is closed, so the unique index only
            // constrains the currently active duty.
            $table->unsignedBigInteger('active_team_id')->nullable()->after('status');
            $table->unsignedBigInteger('active_officer_id')->nullable()->after('active_team_id');
            $table->timestamp('ended_at')->nullable()->after('actual_take_time');

            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            $table->string('deletion_reason', 500)->nullable()->after('deleted_by');

            $table->unique('active_team_id');
            $table->unique('active_officer_id');
            $table->index(['current_team_id', 'shift_date']);
            $table->index(['current_officer_id', 'shift_date']);
            $table->index(['status', 'acknowledged_at']);
        });

        // Append-only governance trail for corrections and cancellations.
        Schema::create('handover_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('integrated_handover_id')->constrained('integrated_handovers')->cascadeOnDelete();
            $table->string('action', 20);
            $table->json('changes')->nullable();
            $table->text('reason');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['integrated_handover_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_corrections');

        Schema::table('integrated_handovers', function (Blueprint $table): void {
            $table->dropUnique(['active_team_id']);
            $table->dropUnique(['active_officer_id']);
            $table->dropIndex(['current_team_id', 'shift_date']);
            $table->dropIndex(['current_officer_id', 'shift_date']);
            $table->dropIndex(['status', 'acknowledged_at']);
            $table->dropConstrainedForeignId('previous_handover_id');
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropColumn([
                'team_assignment_mismatch', 'active_team_id', 'active_officer_id',
                'ended_at', 'deleted_at', 'deletion_reason',
            ]);
        });
    }
};
