<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('incident_evidences', function (Blueprint $table): void {
            $table->string('root_path', 500)->nullable()->after('storage_path');
        });
    }

    public function down(): void
    {
        Schema::table('incident_evidences', function (Blueprint $table): void {
            $table->dropColumn('root_path');
        });

        Schema::dropIfExists('app_settings');
    }
};
