<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table): void {
            $table->softDeletes()->after('closed_at');
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            $table->text('delete_reason')->nullable()->after('deleted_by');

            $table->index(['status', 'deleted_at']);
        });

        Schema::table('work_order_events', function (Blueprint $table): void {
            $table->json('metadata')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('work_order_events', function (Blueprint $table): void {
            $table->dropColumn('metadata');
        });

        Schema::table('work_orders', function (Blueprint $table): void {
            $table->dropForeign(['deleted_by']);
            $table->dropIndex(['status', 'deleted_at']);
            $table->dropColumn(['deleted_at', 'deleted_by', 'delete_reason']);
        });
    }
};
