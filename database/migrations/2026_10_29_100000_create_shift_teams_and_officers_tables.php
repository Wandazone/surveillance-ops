<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_teams', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shift_officers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shift_team_id')->constrained('shift_teams')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('employee_code', 50)->nullable()->unique();
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['shift_team_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_officers');
        Schema::dropIfExists('shift_teams');
    }
};
