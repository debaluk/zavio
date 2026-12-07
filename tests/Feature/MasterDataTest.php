<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemUomConversion;
use App\Models\Supplier;
use App\Models\TaxCode;
use App\Models\Tenant;
use App\Models\UnitOfMeasure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_unit_of_measure_can_be_shared_by_different_tenants(): void
    {
        $unit = UnitOfMeasure::create([
            'code' => 'PCS',
            'name' => 'Pieces',
            'symbol' => 'pcs',
            'decimal_places' => 0,
        ]);

        [$tenantA, $categoryA] = $this->makeTenantAndCategory('tenant-a', 'CAT-A');
        [$tenantB, $categoryB] = $this->makeTenantAndCategory('tenant-b', 'CAT-B');

        $itemA = $this->makeItem($tenantA, $categoryA, $unit, 'ITEM-A');
        $itemB = $this->makeItem($tenantB, $categoryB, $unit, 'ITEM-B');

        $this->assertSame($unit->id, $itemA->baseUnit->id);
        $this->assertSame($unit->id, $itemB->baseUnit->id);
    }

    public function test_item_cannot_reference_category_from_another_tenant(): void
    {
        [$tenantA] = $this->makeTenantAndCategory('tenant-a', 'CAT-A');
        [, $categoryB] = $this->makeTenantAndCategory('tenant-b', 'CAT-B');
        $unit = $this->makeUnit();

        $this->expectException(QueryException::class);

        Item::create([
            'tenant_id' => $tenantA->id,
            'category_id' => $categoryB->id,
            'base_uom_id' => $unit->id,
            'code' => 'ITEM-CROSS',
            'name' => 'Cross Tenant Item',
            'item_type' => 'inventory',
        ]);
    }

    public function test_category_parent_cannot_belong_to_another_tenant(): void
    {
        [$tenantA] = $this->makeTenantAndCategory('tenant-a', 'CAT-A');
        [, $categoryB] = $this->makeTenantAndCategory('tenant-b', 'CAT-B');

        $this->expectException(QueryException::class);

        ItemCategory::create([
            'tenant_id' => $tenantA->id,
            'parent_id' => $categoryB->id,
            'code' => 'CHILD-X',
            'name' => 'Invalid Child',
            'item_type' => 'inventory',
        ]);
    }

    public function test_item_uom_conversion_cannot_reference_item_from_another_tenant(): void
    {
        [$tenantA, $categoryA] = $this->makeTenantAndCategory('tenant-a', 'CAT-A');
        [$tenantB, $categoryB] = $this->makeTenantAndCategory('tenant-b', 'CAT-B');
        $baseUnit = $this->makeUnit('PCS');
        $alternateUnit = $this->makeUnit('BOX');

        $foreignItem = $this->makeItem($tenantB, $categoryB, $baseUnit, 'ITEM-B');

        $this->expectException(QueryException::class);

        ItemUomConversion::create([
            'tenant_id' => $tenantA->id,
            'item_id' => $foreignItem->id,
            'uom_id' => $alternateUnit->id,
            'conversion_factor' => 12,
        ]);
    }

    public function test_master_codes_are_unique_per_tenant_not_globally(): void
    {
        [$tenantA] = $this->makeTenantAndCategory('tenant-a', 'CAT-A');
        [$tenantB] = $this->makeTenantAndCategory('tenant-b', 'CAT-B');

        Customer::create(['tenant_id' => $tenantA->id, 'code' => 'C-001', 'name' => 'Customer A']);
        Customer::create(['tenant_id' => $tenantB->id, 'code' => 'C-001', 'name' => 'Customer B']);
        Supplier::create(['tenant_id' => $tenantA->id, 'code' => 'S-001', 'name' => 'Supplier A']);
        Supplier::create(['tenant_id' => $tenantB->id, 'code' => 'S-001', 'name' => 'Supplier B']);

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('suppliers', 2);

        $this->expectException(QueryException::class);
        Customer::create(['tenant_id' => $tenantA->id, 'code' => 'C-001', 'name' => 'Duplicate']);
    }

    public function test_tax_code_keeps_rate_and_effective_period(): void
    {
        [$tenant] = $this->makeTenantAndCategory('tenant-tax', 'CAT-TAX');

        $tax = TaxCode::create([
            'tenant_id' => $tenant->id,
            'code' => 'VAT-STD',
            'name' => 'Standard VAT',
            'tax_type' => 'VAT',
            'rate' => 11,
            'effective_from' => '2026-01-01',
            'effective_to' => null,
        ]);

        $this->assertSame('11.0000', $tax->fresh()->rate);
        $this->assertSame('2026-01-01', $tax->fresh()->effective_from->toDateString());
    }

    private function makeTenantAndCategory(string $slug, string $categoryCode): array
    {
        $tenant = Tenant::create([
            'name' => $slug,
            'slug' => $slug,
            'status' => 'active',
        ]);

        $category = ItemCategory::create([
            'tenant_id' => $tenant->id,
            'code' => $categoryCode,
            'name' => $categoryCode,
            'item_type' => 'inventory',
        ]);

        return [$tenant, $category];
    }

    private function makeUnit(string $code = 'PCS'): UnitOfMeasure
    {
        return UnitOfMeasure::create([
            'code' => $code,
            'name' => $code,
            'symbol' => strtolower($code),
            'decimal_places' => 0,
        ]);
    }

    private function makeItem(Tenant $tenant, ItemCategory $category, UnitOfMeasure $unit, string $code): Item
    {
        return Item::create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'base_uom_id' => $unit->id,
            'code' => $code,
            'name' => $code,
            'item_type' => 'inventory',
        ]);
    }
}
