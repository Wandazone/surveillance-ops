<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_handovers', function (Blueprint $table): void {
            // Shift identity taken from the roster/master, not typed by hand.
            $table->foreignId('outgoing_team_id')->nullable()->after('outgoing_operator_id')->constrained('shift_teams')->nullOnDelete();
            $table->foreignId('outgoing_officer_id')->nullable()->after('outgoing_team_id')->constrained('shift_officers')->nullOnDelete();
            $table->foreignId('incoming_team_id')->nullable()->after('incoming_operator_id')->constrained('shift_teams')->nullOnDelete();
            $table->foreignId('incoming_officer_id')->nullable()->after('incoming_team_id')->constrained('shift_officers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shift_handovers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('incoming_officer_id');
            $table->dropConstrainedForeignId('incoming_team_id');
            $table->dropConstrainedForeignId('outgoing_officer_id');
            $table->dropConstrainedForeignId('outgoing_team_id');
        });
    }
};
