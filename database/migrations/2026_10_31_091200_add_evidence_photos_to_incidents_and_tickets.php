<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table): void {
            $table->json('evidence_photos')->nullable()->after('footage_time_range');
        });

        Schema::table('incident_events', function (Blueprint $table): void {
            $table->json('metadata')->nullable()->after('notes');
        });

        Schema::table('incident_stakeholders', function (Blueprint $table): void {
            $table->json('evidence_photos')->nullable()->after('attachment_url');
        });

        Schema::table('incident_stakeholder_updates', function (Blueprint $table): void {
            $table->json('evidence_photos')->nullable()->after('attachment_url');
        });

        Schema::table('technician_tickets', function (Blueprint $table): void {
            $table->json('evidence_photos')->nullable()->after('evidence_after_url');
        });
    }

    public function down(): void
    {
        Schema::table('technician_tickets', function (Blueprint $table): void {
            $table->dropColumn('evidence_photos');
        });

        Schema::table('incident_stakeholder_updates', function (Blueprint $table): void {
            $table->dropColumn('evidence_photos');
        });

        Schema::table('incident_stakeholders', function (Blueprint $table): void {
            $table->dropColumn('evidence_photos');
        });

        Schema::table('incident_events', function (Blueprint $table): void {
            $table->dropColumn('metadata');
        });

        Schema::table('incidents', function (Blueprint $table): void {
            $table->dropColumn('evidence_photos');
        });
    }
};
