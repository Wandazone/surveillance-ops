<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('footage_requests', function (Blueprint $table): void {
            $table->foreignId('operational_team_id')->nullable()->after('assigned_engineer_id')->constrained('shift_teams')->nullOnDelete();
            $table->foreignId('operational_officer_id')->nullable()->after('operational_team_id')->constrained('shift_officers')->nullOnDelete();
            $table->timestamp('operational_assigned_at')->nullable()->after('operational_officer_id');
        });
    }

    public function down(): void
    {
        Schema::table('footage_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('operational_officer_id');
            $table->dropConstrainedForeignId('operational_team_id');
            $table->dropColumn('operational_assigned_at');
        });
    }
};
