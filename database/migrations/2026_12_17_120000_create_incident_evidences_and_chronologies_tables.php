<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_evidences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->restrictOnDelete();
            $table->string('original_filename', 255);
            $table->string('stored_filename', 255);
            $table->string('storage_path', 500);
            $table->string('media_type', 20);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->char('file_hash', 64);
            $table->string('snapshot_path', 500)->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['incident_id', 'created_at']);
            $table->index(['incident_id', 'stored_filename']);
            $table->index(['incident_id', 'media_type']);
            $table->index('file_hash');
        });

        Schema::create('incident_chronologies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->restrictOnDelete();
            $table->foreignId('evidence_id')->nullable()->constrained('incident_evidences')->nullOnDelete();
            $table->timestamp('event_time');
            $table->string('camera_or_location', 150)->nullable();
            $table->string('action_tag', 80)->nullable();
            $table->text('description');
            $table->boolean('include_in_pdf')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['incident_id', 'event_time', 'sort_order']);
            $table->index(['incident_id', 'include_in_pdf']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_chronologies');
        Schema::dropIfExists('incident_evidences');
    }
};
