<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table): void {
            // Operational responsibility only. Technical work stays in work_orders.assigned_to.
            $table->foreignId('operational_team_id')->nullable()->after('reported_by')->constrained('shift_teams')->nullOnDelete();
            $table->foreignId('operational_officer_id')->nullable()->after('operational_team_id')->constrained('shift_officers')->nullOnDelete();
            $table->timestamp('operational_assigned_at')->nullable()->after('operational_officer_id');
        });

        Schema::table('work_orders', function (Blueprint $table): void {
            // Operational monitoring responsibility, separate from technical assigned_to.
            $table->foreignId('operational_team_id')->nullable()->after('assigned_to')->constrained('shift_teams')->nullOnDelete();
            $table->foreignId('operational_officer_id')->nullable()->after('operational_team_id')->constrained('shift_officers')->nullOnDelete();
            $table->timestamp('operational_assigned_at')->nullable()->after('operational_officer_id');
        });

        Schema::create('handover_ownership_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('integrated_handover_id')->constrained('integrated_handovers')->restrictOnDelete();
            $table->string('transferable_type', 120);
            $table->unsignedBigInteger('transferable_id');
            $table->string('record_reference', 60)->nullable();
            $table->foreignId('previous_team_id')->nullable()->constrained('shift_teams')->nullOnDelete();
            $table->foreignId('previous_officer_id')->nullable()->constrained('shift_officers')->nullOnDelete();
            $table->foreignId('new_team_id')->constrained('shift_teams')->restrictOnDelete();
            $table->foreignId('new_officer_id')->constrained('shift_officers')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transferred_at');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['integrated_handover_id', 'transferable_type', 'transferable_id'], 'handover_transfer_unique');
            $table->index(['transferable_type', 'transferable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_ownership_transfers');

        Schema::table('work_orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('operational_officer_id');
            $table->dropConstrainedForeignId('operational_team_id');
            $table->dropColumn('operational_assigned_at');
        });

        Schema::table('incidents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('operational_officer_id');
            $table->dropConstrainedForeignId('operational_team_id');
            $table->dropColumn('operational_assigned_at');
        });
    }
};
