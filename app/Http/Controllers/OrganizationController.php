<?php

namespace App\Http\Controllers;

use App\Models\BusinessType;
use App\Models\BusinessUnit;
use App\Models\Entity;
use App\Support\Authorization\OrganizationAccess;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    public function index(TenantContext $context, OrganizationAccess $access, Request $request)
    {
        $tenant = $context->tenant();

        return view('organization.index', [
            'tenant' => $tenant,
            'entities' => $access->entitiesQuery($request->user())->with('businessUnits.businessType')->orderBy('name')->get(),
            'businessUnits' => $access->businessUnitsQuery($request->user())
                ->whereNotIn('business_units.entity_id', $access->entitiesQuery($request->user())->select('entities.id'))
                ->with(['entity:id,code,name', 'businessType'])
                ->orderBy('name')
                ->get(),
            'businessTypes' => BusinessType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateTenant(Request $request, TenantContext $context, OrganizationAccess $access)
    {
        abort_unless($access->hasTenantWideAccess($request->user()), 404);
        $tenant = $context->tenant();
        $request->merge(['name' => trim($request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $tenant->name = $data['name'];
        $oldLogo = null;
        if ($request->hasFile('logo')) {
            $oldLogo = $this->replaceLogo($tenant, $request->file('logo'), 'tenants/'.$tenant->id);
        }
        $tenant->save();
        if ($oldLogo) Storage::disk('public')->delete($oldLogo);

        return back()->with('status', 'Identitas organisasi berhasil diperbarui.');
    }

    public function storeEntity(Request $request, TenantContext $context, OrganizationAccess $access)
    {
        abort_unless($access->hasTenantWideAccess($request->user()), 404);
        $tenant = $context->tenant();
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('entities')->where('tenant_id', $tenant->id)],
            'name' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'tax_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $entity = Entity::create([
            'tenant_id' => $tenant->id,
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'legal_name' => $data['legal_name'] ?? null,
            'tax_number' => $data['tax_number'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        if ($request->hasFile('logo')) {
            $entity->logo_path = $request->file('logo')->store('tenants/'.$tenant->id.'/entities', 'public');
            $entity->save();
        }

        return back()->with('status', 'Entity berhasil ditambahkan.');
    }

    public function storeBusinessUnit(Request $request, TenantContext $context, OrganizationAccess $access)
    {
        $tenant = $context->tenant();
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'entity_id' => ['required', 'uuid', Rule::exists('entities', 'id')->where('tenant_id', $tenant->id)],
            'business_type_id' => ['required', 'uuid', Rule::exists('business_types', 'id')->where('is_active', true)],
            'code' => ['required', 'string', 'max:30', Rule::unique('business_units', 'code')->where('entity_id', $request->input('entity_id'))],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        // Entity tujuan harus berada dalam scope Membership pengguna.
        $access->entitiesQuery($request->user())->whereKey($data['entity_id'])->firstOrFail();

        $unit = BusinessUnit::create([
            'tenant_id' => $tenant->id,
            'entity_id' => $data['entity_id'],
            'business_type_id' => $data['business_type_id'],
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
        ]);

        if ($request->hasFile('logo')) {
            $unit->logo_path = $request->file('logo')->store('tenants/'.$tenant->id.'/business-units', 'public');
            $unit->save();
        }

        return back()->with('status', 'Business Unit berhasil ditambahkan.');
    }

    /**
     * Simpan path logo baru; file lama dihapus setelah perubahan database berhasil.
     */
    private function replaceLogo(object $model, $file, string $directory): ?string
    {
        $oldPath = $model->logo_path;
        $model->logo_path = $file->store($directory, 'public');

        return $oldPath;
    }
}
