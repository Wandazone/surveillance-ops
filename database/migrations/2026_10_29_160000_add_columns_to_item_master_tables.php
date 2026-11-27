<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The item master tables (categories, brands, units, items, item_variants) were
 * created as empty placeholders containing only an id and timestamps. Application
 * code already reads and filters on columns such as `items.name` and
 * `items.is_active`, which silently returned no rows on SQLite (it treats unknown
 * quoted identifiers as string literals) and would raise "unknown column" on
 * MySQL/PostgreSQL.
 *
 * This migration completes the documented schema (docs/05-DATABASE-SCHEMA.md) in a
 * purely additive, reversible way. New columns are nullable or defaulted so that
 * any pre-existing rows stay valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->string('code', 60)->nullable()->unique()->after('id');
            $table->string('name', 150)->default('')->after('code');
            $table->foreignId('parent_id')->nullable()->after('name')->constrained('categories')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('parent_id')->index();
        });

        Schema::table('brands', function (Blueprint $table): void {
            $table->string('name', 150)->default('')->after('id');
            $table->boolean('is_active')->default(true)->after('name')->index();
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->string('code', 30)->nullable()->unique()->after('id');
            $table->string('name', 100)->default('')->after('code');
            $table->boolean('allow_decimal')->default(false)->after('name');
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->string('code', 60)->nullable()->unique()->after('id');
            $table->string('name', 200)->default('')->after('code');
            $table->text('description')->nullable()->after('name');
            $table->foreignId('category_id')->nullable()->after('description')->constrained('categories')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->after('category_id')->constrained('brands')->nullOnDelete();
            $table->string('item_type', 20)->default('consumable')->after('brand_id')->index();
            $table->string('model', 120)->nullable()->after('item_type');
            $table->string('specification', 255)->nullable()->after('model');
            $table->foreignId('base_unit_id')->nullable()->after('specification')->constrained('units')->nullOnDelete();
            $table->decimal('min_stock', 12, 2)->default(0)->after('base_unit_id');
            $table->decimal('max_stock', 12, 2)->nullable()->after('min_stock');
            $table->decimal('safety_stock', 12, 2)->nullable()->after('max_stock');
            $table->foreignId('default_warehouse_id')->nullable()->after('safety_stock')->constrained('warehouses')->nullOnDelete();
            $table->decimal('standard_cost', 14, 2)->nullable()->after('default_warehouse_id');
            $table->boolean('is_active')->default(true)->after('standard_cost')->index();
        });

        Schema::table('item_variants', function (Blueprint $table): void {
            $table->foreignId('item_id')->nullable()->after('id')->constrained('items')->cascadeOnDelete();
            $table->string('sku', 80)->nullable()->unique()->after('item_id');
            $table->string('variant_name', 150)->default('')->after('sku');
            $table->string('specification', 255)->nullable()->after('variant_name');
            $table->foreignId('unit_id')->nullable()->after('specification')->constrained('units')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('unit_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('item_variants', function (Blueprint $table): void {
            $table->dropIndex(['is_active']);
            $table->dropUnique(['sku']);
            $table->dropConstrainedForeignId('item_id');
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn(['sku', 'variant_name', 'specification', 'is_active']);
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->dropIndex(['item_type']);
            $table->dropIndex(['is_active']);
            $table->dropUnique(['code']);
            $table->dropConstrainedForeignId('category_id');
            $table->dropConstrainedForeignId('brand_id');
            $table->dropConstrainedForeignId('base_unit_id');
            $table->dropConstrainedForeignId('default_warehouse_id');
            $table->dropColumn([
                'code', 'name', 'description', 'item_type', 'model', 'specification',
                'min_stock', 'max_stock', 'safety_stock', 'standard_cost', 'is_active',
            ]);
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'name', 'allow_decimal']);
        });

        Schema::table('brands', function (Blueprint $table): void {
            $table->dropIndex(['is_active']);
            $table->dropColumn(['name', 'is_active']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex(['is_active']);
            $table->dropUnique(['code']);
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['code', 'name', 'is_active']);
        });
    }
};
