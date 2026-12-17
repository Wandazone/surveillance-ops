<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_evidence_tags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incident_evidence_id')->constrained('incident_evidences')->cascadeOnDelete();
            $table->decimal('timestamp_seconds', 10, 3)->unsigned();
            $table->string('label', 200);
            $table->string('color', 24)->default('cobalt');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['incident_evidence_id', 'timestamp_seconds']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_evidence_tags');
    }
};
