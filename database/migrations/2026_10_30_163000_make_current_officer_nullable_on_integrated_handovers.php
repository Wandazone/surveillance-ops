<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integrated_handovers', function (Blueprint $table): void {
            $table->unsignedBigInteger('current_officer_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep nullable for two-party team handovers awaiting receiving officer acceptance.
    }
};
