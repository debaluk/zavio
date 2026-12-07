<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\BusinessType;
use App\Models\BusinessUnit;
use App\Models\BusinessUnitSetting;
use App\Models\Entity;
use App\Models\EntitySetting;
use App\Models\FiscalYear;
use App\Models\NumberingProfile;
use App\Models\Tenant;
use App\Models\Warehouse;
use App\Services\Organization\DocumentNumberGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_must_belong_to_a_business_unit_in_the_same_tenant(): void
    {
        [, , $unitA] = $this->makeOrganization('tenant-a', 'ENTITY-A', 'UNIT-A');
        [, , $unitB] = $this->makeOrganization('tenant-b', 'ENTITY-B', 'UNIT-B');

        $warehouse = Warehouse::create([
            'tenant_id' => $unitA->tenant_id,
            'business_unit_id' => $unitA->id,
            'code' => 'WH-01',
            'name' => 'Gudang Utama',
        ]);

        $this->assertSame($unitA->id, $warehouse->businessUnit->id);

        $this->expectException(QueryException::class);

        Warehouse::create([
            'tenant_id' => $unitA->tenant_id,
            'business_unit_id' => $unitB->id,
            'code' => 'WH-X',
            'name' => 'Gudang Lintas Tenant',
        ]);
    }

    public function test_entity_and_business_unit_settings_store_structured_values(): void
    {
        [, $entity, $unit] = $this->makeOrganization();

        $entitySetting = EntitySetting::create([
            'tenant_id' => $entity->tenant_id,
            'entity_id' => $entity->id,
            'setting_key' => 'base_currency',
            'setting_value' => ['code' => 'IDR'],
        ]);

        $unitSetting = BusinessUnitSetting::create([
            'tenant_id' => $unit->tenant_id,
            'business_unit_id' => $unit->id,
            'setting_key' => 'operational_mode',
            'setting_value' => ['mode' => 'retail'],
        ]);

        $this->assertSame(['code' => 'IDR'], $entitySetting->fresh()->setting_value);
        $this->assertSame(['mode' => 'retail'], $unitSetting->fresh()->setting_value);
    }

    public function test_accounting_period_must_reference_a_fiscal_year_of_the_same_entity(): void
    {
        [, $entityA] = $this->makeOrganization('tenant-period', 'ENTITY-A', 'UNIT-A');
        $tenant = Tenant::whereKey($entityA->tenant_id)->firstOrFail();
        $entityB = Entity::create([
            'tenant_id' => $tenant->id,
            'code' => 'ENTITY-B',
            'name' => 'Entity B',
        ]);

        $year = FiscalYear::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entityA->id,
            'code' => 'FY2027',
            'name' => 'Tahun Buku 2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'status' => 'open',
        ]);

        $period = AccountingPeriod::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entityA->id,
            'fiscal_year_id' => $year->id,
            'period_no' => 1,
            'code' => '2027-01',
            'name' => 'Januari 2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-01-31',
            'status' => 'open',
        ]);

        $this->assertSame($year->id, $period->fiscalYear->id);

        $this->expectException(QueryException::class);

        AccountingPeriod::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entityB->id,
            'fiscal_year_id' => $year->id,
            'period_no' => 1,
            'code' => '2027-01',
            'name' => 'Januari 2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-01-31',
            'status' => 'open',
        ]);
    }

    public function test_document_number_generator_increments_and_resets_by_month(): void
    {
        [, $entity, $unit] = $this->makeOrganization();
        $profile = NumberingProfile::create([
            'tenant_id' => $entity->tenant_id,
            'entity_id' => $entity->id,
            'document_type' => 'INV',
            'name' => 'Invoice',
            'reset_policy' => 'monthly',
            'numbering_scope' => 'business_unit',
            'include_business_unit' => true,
            'format_pattern' => '{YYYY}/{MM}/{BU}/{TYPE}/{SEQ}',
            'is_active' => true,
        ]);

        $generator = app(DocumentNumberGenerator::class);
        $date = CarbonImmutable::parse('2026-12-07');

        $this->assertSame('2026/12/UNIT-A/INV/000001', $generator->generate($profile, $date, $unit));
        $this->assertSame('2026/12/UNIT-A/INV/000002', $generator->generate($profile, $date, $unit));
        $this->assertSame('2027/01/UNIT-A/INV/000001', $generator->generate($profile, CarbonImmutable::parse('2027-01-01'), $unit));
    }

    public function test_fiscal_year_cannot_be_deleted_while_accounting_period_exists(): void
    {
        [$tenant, $entity] = $this->makeOrganization('tenant-delete-year', 'ENTITY-DELETE', 'UNIT-DELETE');

        $year = FiscalYear::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'code' => 'FY2027',
            'name' => 'Tahun Buku 2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'status' => 'open',
        ]);

        AccountingPeriod::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'fiscal_year_id' => $year->id,
            'period_no' => 1,
            'code' => '2027-01',
            'name' => 'Januari 2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-01-31',
            'status' => 'open',
        ]);

        $this->expectException(QueryException::class);

        $year->delete();
    }

    private function makeOrganization(
        string $tenantSlug = 'tenant-config',
        string $entityCode = 'ENTITY-01',
        string $unitCode = 'UNIT-A'
    ): array {
        $tenant = Tenant::create([
            'name' => $tenantSlug,
            'slug' => $tenantSlug,
            'status' => 'active',
        ]);

        $entity = Entity::create([
            'tenant_id' => $tenant->id,
            'code' => $entityCode,
            'name' => $entityCode,
        ]);

        $type = BusinessType::firstOrCreate(
            ['code' => 'CONFIG-SERVICE'],
            ['name' => 'Service', 'is_active' => true]
        );

        $unit = BusinessUnit::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $entity->id,
            'business_type_id' => $type->id,
            'code' => $unitCode,
            'name' => $unitCode,
        ]);

        return [$tenant, $entity, $unit];
    }
}
