<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integrated_handovers', function (Blueprint $table): void {
            $table->json('readiness_checklist')->nullable()->after('outstanding_notes');
            $table->text('operational_notes')->nullable()->after('readiness_checklist');
            $table->text('receiver_notes')->nullable()->after('operational_notes');
        });
    }

    public function down(): void
    {
        Schema::table('integrated_handovers', function (Blueprint $table): void {
            $table->dropColumn(['readiness_checklist', 'operational_notes', 'receiver_notes']);
        });
    }
};
