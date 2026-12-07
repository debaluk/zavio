<?php

namespace App\Http\Controllers;

use App\Models\BusinessType;
use App\Models\BusinessUnit;
use App\Models\Entity;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    public function index(TenantContext $context)
    {
        $tenant = $context->tenant();

        return view('organization.index', [
            'tenant' => $tenant,
            'entities' => $tenant->entities()->with('businessUnits.businessType')->orderBy('name')->get(),
            'businessTypes' => BusinessType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateTenant(Request $request, TenantContext $context)
    {
        $tenant = $context->tenant();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $tenant->name = $data['name'];
        if ($request->hasFile('logo')) {
            $this->replaceLogo($tenant, $request->file('logo'), 'tenants/'.$tenant->id);
        }
        $tenant->save();

        return back()->with('status', 'Identitas organisasi berhasil diperbarui.');
    }

    public function storeEntity(Request $request, TenantContext $context)
    {
        $tenant = $context->tenant();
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

    public function storeBusinessUnit(Request $request, TenantContext $context)
    {
        $tenant = $context->tenant();
        $data = $request->validate([
            'entity_id' => ['required', 'uuid', Rule::exists('entities', 'id')->where('tenant_id', $tenant->id)],
            'business_type_id' => ['required', 'uuid', Rule::exists('business_types', 'id')->where('is_active', true)],
            'code' => ['required', 'string', 'max:30', Rule::unique('business_units', 'code')->where('entity_id', $request->input('entity_id'))],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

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
     * Simpan logo organisasi dan hapus logo lama setelah file baru berhasil disimpan.
     */
    private function replaceLogo(object $model, $file, string $directory): void
    {
        $newPath = $file->store($directory, 'public');
        $oldPath = $model->logo_path;

        $model->logo_path = $newPath;
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }
    }
}
