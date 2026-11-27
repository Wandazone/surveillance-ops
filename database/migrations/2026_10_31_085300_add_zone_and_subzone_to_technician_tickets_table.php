<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technician_tickets', function (Blueprint $table): void {
            $table->string('zone', 100)->nullable()->after('location_id');
            $table->string('subzone', 150)->nullable()->after('zone');
        });
    }

    public function down(): void
    {
        Schema::table('technician_tickets', function (Blueprint $table): void {
            $table->dropColumn(['zone', 'subzone']);
        });
    }
};
