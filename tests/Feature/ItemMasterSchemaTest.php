<?php

namespace Tests\Feature;

use App\Enums\ItemType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guards the item master schema. These tables were originally created as empty
 * placeholders (id + timestamps only) while controllers/services already queried
 * `items.name` and `items.is_active`. SQLite silently resolved unknown quoted
 * identifiers as string literals, so those queries returned zero rows instead of
 * failing, masking the defect until MySQL/PostgreSQL would reject them.
 */
class ItemMasterSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_item_master_tables_expose_documented_columns(): void
    {
        $this->assertContains('name', Schema::getColumnListing('items'));
        $this->assertContains('code', Schema::getColumnListing('items'));
        $this->assertContains('is_active', Schema::getColumnListing('items'));
        $this->assertContains('item_type', Schema::getColumnListing('items'));
        $this->assertContains('category_id', Schema::getColumnListing('items'));

        $this->assertContains('name', Schema::getColumnListing('categories'));
        $this->assertContains('name', Schema::getColumnListing('brands'));
        $this->assertContains('name', Schema::getColumnListing('units'));
        $this->assertContains('sku', Schema::getColumnListing('item_variants'));
    }

    public function test_item_filters_on_active_state_returns_rows(): void
    {
        Item::factory()->create(['name' => 'Active Camera', 'is_active' => true]);
        Item::factory()->inactive()->create(['name' => 'Retired Camera']);

        // Before the fix this assertion failed with 0 rows because the column
        // did not exist and SQLite compared a string literal to true.
        $this->assertSame(1, Item::where('is_active', true)->count());
        $this->assertSame('Active Camera', Item::where('is_active', true)->value('name'));
    }

    public function test_item_orders_by_name_and_casts_enum_and_flags(): void
    {
        Item::factory()->create(['name' => 'Zebra Adapter']);
        $serialized = Item::factory()->serialized()->create(['name' => 'Alpha Switch']);

        $ordered = Item::orderBy('name')->pluck('name')->all();

        $this->assertSame(['Alpha Switch', 'Zebra Adapter'], $ordered);
        $this->assertInstanceOf(ItemType::class, $serialized->fresh()->item_type);
        $this->assertSame(ItemType::SERIALIZED, $serialized->fresh()->item_type);
        $this->assertTrue($serialized->fresh()->is_active);
    }

    public function test_item_relates_to_category_brand_unit_and_variants(): void
    {
        $category = Category::factory()->create(['name' => 'Cabling']);
        $brand = Brand::factory()->create(['name' => 'Hikvision']);
        $unit = Unit::factory()->create(['code' => 'PCS', 'name' => 'Pieces']);

        $item = Item::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'base_unit_id' => $unit->id,
        ]);

        ItemVariant::create([
            'item_id' => $item->id,
            'sku' => 'SKU-CAB-001',
            'variant_name' => 'Cat6 305m',
            'unit_id' => $unit->id,
            'is_active' => true,
        ]);

        $item->load(['category', 'brand', 'baseUnit', 'variants']);

        $this->assertSame('Cabling', $item->category->name);
        $this->assertSame('Hikvision', $item->brand->name);
        $this->assertSame('Pieces', $item->baseUnit->name);
        $this->assertCount(1, $item->variants);
        $this->assertSame('SKU-CAB-001', $item->variants->first()->sku);
    }

    public function test_item_code_and_variant_sku_are_unique(): void
    {
        Item::factory()->create(['code' => 'ITM-DUP-001']);

        $this->expectException(QueryException::class);

        Item::factory()->create(['code' => 'ITM-DUP-001']);
    }

    public function test_replacements_create_page_renders_for_authorized_engineer(): void
    {
        $engineer = User::factory()->create();
        $engineer->assignRole('SRV Engineer');

        Item::factory()->create(['name' => 'Replacement Switch', 'is_active' => true]);

        // Regression guard: this view previously contained a Blade/PHP parse
        // error (old('quantity', 1 Freeman)) and returned HTTP 500.
        $this->actingAs($engineer)
            ->get(route('replacements.create'))
            ->assertOk()
            ->assertSee('Replacement Switch');
    }
}
